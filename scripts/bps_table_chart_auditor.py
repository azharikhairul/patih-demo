"""
Universal Local Table, Arithmetic, Vector-Chart, and Cross-Validation Module (Zero External API).
Analyzes extracted PyMuPDF tables, narrative vs table consistency, vector charts vs tables,
and cross-table statistical integrity without hardcoded per-district rules.
"""

import re
import math
from bps_reference_data import (
    DISCRETE_COLUMN_KEYWORDS,
    NON_SUM_COLUMN_KEYWORDS,
    SOURCE_AGENCY_KEYWORDS,
)


def parse_bps_number(raw, locale="id"):
    """
    Parse Indonesian/BPS or English formatted numbers safely into float.
    Strips footnote superscripts (e, r, *) and handles thousands/decimals by locale.
    Returns None if not a valid numeric value (e.g. '-', '...', 'NA', text).
    """
    if raw is None:
        return None
    s = str(raw).strip()
    if not s or s in {"-", "–", "—", "...", "..", "…", "NA", "na", "N/A", "~0"}:
        return None
    # Strip trailing BPS markers or single letter footnotes like 18,40r or 100*
    s = re.sub(r'[\*†‡]+$', '', s).strip()
    s = re.sub(r'(?<=\d)\s*[erxsERXS]{1,2}$', '', s).strip()
    if not re.fullmatch(r'-?\d[\d\.,]*', s):
        return None
    if locale == "en":
        if ',' in s and '.' in s:
            if s.rfind('.') > s.rfind(','):
                s = s.replace(',', '')
            else:
                s = s.replace('.', '').replace(',', '.')
        elif ',' in s:
            parts = s.split(',')
            if all(len(p) == 3 for p in parts[1:]):
                s = s.replace(',', '')
            else:
                s = s.replace(',', '.')
    else:
        if ',' in s and '.' in s:
            if s.rfind(',') > s.rfind('.'):
                s = s.replace('.', '').replace(',', '.')
            else:
                s = s.replace(',', '')
        elif ',' in s:
            s = s.replace(',', '.')
        elif '.' in s:
            parts = s.split('.')
            if all(len(p) == 3 for p in parts[1:]):
                s = s.replace('.', '')
    try:
        return float(s)
    except ValueError:
        return None


def extract_clean_tables_from_doc(doc, body_pages_range, pages_text):
    """
    Extract structured tables across body pages while filtering out rotated diagonal
    watermarks (dir != (1,0)) and recording right-edge coordinates for alignment checks.
    """
    extracted = []
    for pno in body_pages_range:
        p_idx = pno - 1
        if not (0 <= p_idx < len(doc)):
            continue
        pt = pages_text[p_idx]
        if "DAFTAR TABEL" in pt.upper() or "LIST OF TABLES" in pt.upper():
            continue
        if not re.search(r'\bTabel\b|\bTable\b|\bLanjutan\b', pt, re.IGNORECASE):
            continue

        page = doc[p_idx]
        try:
            tf = page.find_tables()
            tables = tf.tables if tf else []
        except Exception:
            tables = []
        if not tables:
            continue

        # Collect horizontal non-watermark words with bboxes once per page
        clean_words = []
        p_dict = page.get_text("dict")
        for b in p_dict.get("blocks", []):
            if b.get("type") != 0:
                continue
            for l in b.get("lines", []):
                ldir = l.get("dir", (1.0, 0.0))
                # Skip rotated watermark spans (e.g. 45-deg bps.go.id URL)
                if abs(ldir[0] - 1.0) > 0.05 or abs(ldir[1]) > 0.05:
                    continue
                for s in l.get("spans", []):
                    stxt = s.get("text", "")
                    if not stxt or not stxt.strip():
                        continue
                    low = stxt.strip().lower()
                    if "bps.go.id" in low or low.startswith("http"):
                        continue
                    bb = s.get("bbox", (0.0, 0.0, 0.0, 0.0))
                    # Split into token spans preserving approximate x0/x1 or treat tight span
                    if " " in stxt.strip():
                        w_tot = max(1.0, bb[2] - bb[0])
                        t_len = max(1, len(stxt))
                        cur = 0
                        for m_tok in re.finditer(r'\S+', stxt):
                            tx0 = bb[0] + w_tot * (m_tok.start() / t_len)
                            tx1 = bb[0] + w_tot * (m_tok.end() / t_len)
                            clean_words.append((tx0, bb[1], tx1, bb[3], m_tok.group(0), float(s.get("size", 8.0))))
                    else:
                        clean_words.append((bb[0], bb[1], bb[2], bb[3], stxt.strip(), float(s.get("size", 8.0))))

        # Locate table number/title heading above each table on this page
        t_headers = list(re.finditer(
            r'(?:Lanjutan\s+Tabel|Continued\s+Table|Tabel|Table)\s*(?:/\s*(?:Table|Continued\s+Table)\s*)?(\d+\.\d+(?:\.\d+)?)\s*([^\n]*(?:\n[^\n]*){0,3})',
            pt, re.IGNORECASE
        ))
        # Fallback for Boalemo/Kota Gorontalo layout where '2.2.1 <Title>\n...\nTabel\nTable' puts 'Tabel' below title
        if not t_headers:
            t_headers = list(re.finditer(
                r'(?m)^[ \t]*(\d+\.\d+(?:\.\d+)?)[ \t]+([^\n]{8,}(?:\n[^\n]*){0,3})',
                pt
            ))
        has_page_cont_marker = bool(re.search(r'(?:Lanjutan\s+Tabel|Continued\s+Table)\b', pt, re.IGNORECASE))
        # Also count inner vertical drawings inside table bbox
        draws = page.get_drawings()

        for tb_idx, tb in enumerate(tables):
            tb_bbox = tb.bbox
            if not tb.rows or len(tb.rows) < 2:
                continue
            rows_matrix = []
            rows_coords = []
            for row in tb.rows:
                row_vals = []
                row_boxes = []
                for cell in row.cells:
                    if cell is None:
                        row_vals.append(None)
                        row_boxes.append(None)
                        continue
                    cx0, cy0, cx1, cy1 = cell
                    cell_w = [
                        w for w in clean_words
                        if (cx0 - 1.5) <= ((w[0] + w[2]) / 2.0) <= (cx1 + 1.5)
                        and (cy0 - 1.5) <= ((w[1] + w[3]) / 2.0) <= (cy1 + 1.5)
                    ]
                    cell_w.sort(key=lambda w: (round(w[1] / 3.0), w[0]))
                    cell_txt = " ".join(w[4] for w in cell_w).strip()
                    row_vals.append(cell_txt)
                    row_boxes.append((cell, cell_w))

                # Merge staggered InDesign sub-rows (e.g. Asparaga Tabel 5.1 where col 2-3 sit 1 sub-row lower under None stub)
                if rows_matrix and (row_vals[0] is None or row_vals[0].strip() == ""):
                    non_empty_cols = [j for j in range(1, len(row_vals)) if row_vals[j] is not None and row_vals[j].strip() != ""]
                    if non_empty_cols and len(row_vals) == len(rows_matrix[-1]):
                        can_merge = all(
                            rows_matrix[-1][j] is None or rows_matrix[-1][j].strip() == ""
                            for j in non_empty_cols
                        )
                        if can_merge:
                            for j in non_empty_cols:
                                rows_matrix[-1][j] = row_vals[j]
                                rows_coords[-1][j] = row_boxes[j]
                            continue
                    # Drop purely blank None-stub spacer sub-rows
                    if row_vals[0] is None and not non_empty_cols:
                        continue

                rows_matrix.append(row_vals)
                rows_coords.append(row_boxes)

            # Determine best matching table number on page
            tnum = None
            ttitle = ""
            is_cont = has_page_cont_marker
            if t_headers:
                pick = t_headers[min(tb_idx, len(t_headers) - 1)]
                tnum = pick.group(1)
                if "lanjutan" in pick.group(0).lower() or "continued" in pick.group(0).lower():
                    is_cont = True
                ttitle = re.sub(r'\s+', ' ', pick.group(2)).strip()

            # Check inner vertical gridlines (excluding leftmost/rightmost outer border)
            inner_vlines = 0
            for d in draws:
                r_box = d.get("rect")
                if not r_box:
                    continue
                rw = r_box.width
                rh = r_box.height
                if rw <= 2.0 and rh >= 20.0:
                    if (tb_bbox[0] + 5.0) < r_box.x0 < (tb_bbox[2] - 5.0) and (tb_bbox[1] - 5) <= r_box.y0 and r_box.y1 <= (tb_bbox[3] + 5):
                        inner_vlines += 1

            extracted.append({
                "page_pdf": pno,
                "tnum": tnum,
                "ttitle": ttitle,
                "is_continuation": is_cont,
                "bbox": tb_bbox,
                "rows": rows_matrix,
                "coords": rows_coords,
                "inner_vlines": inner_vlines,
            })

    return extracted


def _collect_table_notes_and_sources(page_text, after_table_y=0):
    has_source = bool(re.search(r'(?:Sumber|Source)\s*:', page_text, re.IGNORECASE))
    src_m = re.search(r'(?m)^[ \t]*(?:Sumber|Source)\s*:\s*(.+)', page_text, re.IGNORECASE)
    cat_m = re.search(r'(?m)^[ \t]*(?:Catatan|Note)\s*:\s*(.+)', page_text, re.IGNORECASE)
    note_before_src = True
    if src_m and cat_m:
        note_before_src = page_text.find(cat_m.group(0)) < page_text.find(src_m.group(0))
    return has_source, src_m.group(1).strip() if src_m else "", cat_m.group(1).strip() if cat_m else "", note_before_src


def audit_tables_deep(auditor):
    """
    Run universal arithmetic, column-sequence, blank-cell, discrete-decimal,
    copy-paste row cloning, alignment, gridline, and note/source audits over clean extracted tables.
    """
    tables = getattr(auditor, "extracted_tables", [])
    if not tables:
        return

    pu_text = "\n".join(auditor.pages_text[p - 1] for p in auditor.structure.get("penjelasan_umum_pages", []) if 1 <= p <= auditor.total_pages).lower()
    seen_repeated_notes = {}
    sex_ratio_tables_seen = set()
    prev_max_col_by_tnum = {}

    # Pre-index table occurrences by table number and page for multi-page continuation lookup
    tables_by_page = {}
    for idx_t, _tb in enumerate(tables):
        tables_by_page.setdefault(_tb["page_pdf"], []).append((idx_t, _tb))

    for tb_idx_global, tb in enumerate(tables):
        pno = tb["page_pdf"]
        pbk = auditor._get_page_book(pno, "-")
        stage, sec = auditor._get_stage_and_section_for_page(pno)
        tnum = tb["tnum"] or "?"
        ttitle = tb["ttitle"] or ""
        t_lbl = f"Tabel {tnum}" if tnum != "?" else f"Tabel (Hal. {pno})"
        rows = tb["rows"]
        coords = tb["coords"]
        if len(rows) < 2:
            continue

        # 1. Detect column-number row e.g. ['(1)', '(2)', '(3)']
        col_num_idx = -1
        col_nums = []
        for r_i, r in enumerate(rows[:6]):
            parsed_c = []
            for c_val in r:
                if c_val is None:
                    continue
                m_c = re.fullmatch(r'\((\d+)\)', c_val.strip())
                if m_c:
                    parsed_c.append(int(m_c.group(1)))
            if len(parsed_c) >= 2 and parsed_c[0] in (1, 2):
                col_num_idx = r_i
                col_nums = parsed_c
                break

        if col_num_idx >= 0 and col_nums:
            expected_seq = list(range(1, len(col_nums) + 1))
            is_valid_wide_split = False
            if col_nums[0] == 1 and len(col_nums) >= 3 and col_nums[1] > 2:
                # Wide horizontal split table: (1) followed by contiguous continuation columns (e.g. 1, 5, 6, 7)
                rest_ok = all(col_nums[k] == col_nums[k - 1] + 1 for k in range(2, len(col_nums)))
                prev_m = prev_max_col_by_tnum.get(tnum, 0)
                pt_prev = auditor.pages_text[pno - 2] if pno >= 2 else ""
                if rest_ok and (
                    tb["is_continuation"]
                    or (prev_m > 0 and col_nums[1] == prev_m + 1)
                    or (tnum != "?" and re.search(rf'\b{re.escape(tnum)}\b', pt_prev))
                ):
                    is_valid_wide_split = True
            if tnum != "?":
                prev_max_col_by_tnum[tnum] = max(prev_max_col_by_tnum.get(tnum, 0), max(col_nums))
            if col_nums != expected_seq and col_nums[0] == 1 and not is_valid_wide_split:
                auditor._add(
                    stage, sec, "kritis", pno, pbk,
                    "Struktur & Penomoran Kolom Tabel",
                    f"Penomoran Kolom {t_lbl} Melompat / Tidak Berurut ({', '.join(f'({c})' for c in col_nums)})",
                    f"Pada {t_lbl} (PDF Hal {pno}), nomor kolom tertulis ({'), ('.join(map(str, col_nums))}), tidak berurutan (1) s.d. ({len(col_nums)}). Sesuai Pedoman BPS 2023 subbab 4.4.2.3, nomor kolom wajib berurut tanpa melompat atau ganda.",
                    f"Perbaiki penomoran kolom pada {t_lbl} menjadi berurutan mulai (1) s.d. ({len(col_nums)}).",
                    rule_id="PUP-X02", matched_text=f"({col_nums[0]})"
                )

        # Determine header boundary and body rows
        data_start = col_num_idx + 1 if col_num_idx >= 0 else 1
        # Column headers merged per column index
        ncols = max(len(r) for r in rows)
        col_headers = []
        for c_i in range(ncols):
            parts = []
            for r_i in range(max(1, data_start if col_num_idx >= 0 else 1)):
                if r_i == col_num_idx:
                    continue
                val = rows[r_i][c_i] if c_i < len(rows[r_i]) else None
                if val:
                    parts.append(val.strip())
            col_headers.append(" ".join(parts).strip())

        body_rows = rows[data_start:]
        body_coords = coords[data_start:]
        if not body_rows:
            continue

        # Locate summary row ('Jumlah', 'Total', 'Kecamatan X')
        total_row_idx = None
        for r_i in range(len(body_rows) - 1, -1, -1):
            c0 = (body_rows[r_i][0] or "").strip().lower()
            if re.match(r'^(?:jumlah|total|jumlah keseluruhan)\b', c0) or (
                getattr(auditor, "target_district", "") and auditor.target_district.lower() in c0 and "kecamatan" in c0
            ):
                if "rata" not in c0 and "persen" not in c0:
                    total_row_idx = r_i
                    break

        # 2. Blank cell detection in detail rows (skip total_row_idx where non-additive columns remain empty intentionally)
        blank_cols = []
        for r_i, r in enumerate(body_rows):
            if r_i == total_row_idx:
                continue
            stub = (r[0] or "").strip()
            if not stub:
                continue
            populated_data = [j for j in range(1, len(r)) if r[j] is not None and r[j].strip() != ""]
            if not populated_data:
                continue  # skip multiline wrapped stub row or category subheader row
            for j in range(1, len(r)):
                if r[j] is not None and r[j].strip() == "":
                    blank_cols.append((stub[:25], j + 1))

        if blank_cols and not tb["is_continuation"]:
            ex_stub, ex_col = blank_cols[0]
            auditor._add(
                stage, sec, "mayor", pno, pbk,
                "Kelengkapan Isian Sel Tabel",
                f"Sel Kosong Tanpa Simbol Baku pada {t_lbl} ({len(blank_cols)} Sel)",
                f"Pada {t_lbl} (PDF Hal {pno}) ditemukan {len(blank_cols)} sel kosong tanpa angka atau simbol standar BPS ('–' atau '...'), misalnya pada baris '{ex_stub}' kolom ({ex_col}).",
                "Isi sel yang kosong dengan tanda '–' (nol/nihil) atau '...' (data tidak tersedia) sesuai Pedoman BPS 2023 hal. 95.",
                rule_id="PUP-X03", matched_text=ex_stub
            )

        # 3. Column-level checks: Summation -> Total, 100%, '...' vs Total, Discrete Decimals, Alignment
        detail_end = total_row_idx if total_row_idx is not None else len(body_rows)
        if detail_end >= 2 and ncols >= 2:
            align_bad_cols = []
            for j in range(1, ncols):
                hdr_low = (col_headers[j] + " " + ttitle).lower()
                raw_cells = [
                    (body_rows[ri][j] or "").strip()
                    for ri in range(detail_end)
                    if j < len(body_rows[ri]) and body_rows[ri][j] is not None
                ]
                parsed_vals = [parse_bps_number(v) for v in raw_cells]
                num_vals = [v for v in parsed_vals if v is not None]
                has_dots_row = any(v in {"...", "..", "…"} for v in raw_cells)
                tot_raw = (body_rows[total_row_idx][j] or "").strip() if (total_row_idx is not None and j < len(body_rows[total_row_idx]) and body_rows[total_row_idx][j] is not None) else None
                tot_val = parse_bps_number(tot_raw) if tot_raw is not None else None

                # Check A: Discrete variables must not carry decimal fraction
                is_discrete = any(k in hdr_low for k in DISCRETE_COLUMN_KEYWORDS) and not any(
                    k in hdr_low for k in ["%", "persen", "rasio", "ratio", "rata", "indeks", "luas", "km", "hektar", "ha", "produksi"]
                )
                if is_discrete:
                    dec_hits = [
                        v for v in raw_cells + ([tot_raw] if tot_raw else [])
                        if v and re.fullmatch(r'\d[\d\.]*,(?!0+$)\d+', v)
                    ]
                    if dec_hits:
                        auditor._add(
                            stage, sec, "kritis", pno, pbk,
                            "Kelogisan Tipe Data Diskret",
                            f"Anomali Pecahan Desimal pada Variabel Diskret {t_lbl} ({dec_hits[0]})",
                            f"Kolom {col_headers[j] or f'({j+1})'} pada {t_lbl} menyajikan variabel diskret/cacahan, namun memuat nilai pecahan desimal '{', '.join(dec_hits[:3])}'.",
                            "Perbaiki data variabel diskret agar disajikan dalam bilangan bulat murni.",
                            rule_id="PUP-X04", matched_text=dec_hits[0]
                        )

                # Check B: Mathematical Sum vs Total row (skip continuation tables cleanly unless total row is on same page)
                is_pct_col = "%" in col_headers[j] or "persentase" in hdr_low or "percentage" in hdr_low
                is_non_sum = any(k in hdr_low for k in NON_SUM_COLUMN_KEYWORDS) and not is_pct_col

                if total_row_idx is not None and tot_val is not None and len(num_vals) >= 2 and not tb["is_continuation"]:
                    # Make sure there are no unparsed non-symbol text rows that indicate incomplete/mixed table
                    unparsed_other = [
                        v for v in raw_cells
                        if v not in {"", "-", "–", "—", "...", "..", "…", "NA", "~0"} and parse_bps_number(v) is None
                    ]
                    col_sum = sum(num_vals)
                    # Case 1: Vertical composition share column summing to 100% (skip horizontal per-row rates like 100% per village)
                    is_vertical_share_hdr = any(k in hdr_low for k in ["distribusi", "distribution", "komposisi", "kontribusi", "share", "persentase penduduk", "persentase luas"])
                    if is_pct_col and abs(tot_val - 100.0) <= 0.1 and not unparsed_other and not has_dots_row and (is_vertical_share_hdr or abs(col_sum - 100.0) <= 35.0):
                        diff_100 = abs(col_sum - 100.0)
                        if diff_100 > 0.6:
                            auditor._add(
                                stage, sec, "kritis", pno, pbk,
                                "Validasi Matematika & Persentase Tabel",
                                f"Penjumlahan Persentase {t_lbl} Kolom ({j+1}) Tidak Mencapai 100% ({col_sum:.2f}%)",
                                f"Total persentase pada {t_lbl} kolom '{col_headers[j] or f'({j+1})'}' tercetak {tot_raw}, sedangkan penjumlahan rincian baris menghasilkan {col_sum:.2f}% (selisih {diff_100:.2f}%).",
                                f"Periksa kembali rincian angka persentase pada {t_lbl} kolom ({j+1}).",
                                rule_id="PUP-X01", matched_text=str(tot_raw)
                            )
                    # Case 2: Additive count/quantity column (with Subtotal row awareness)
                    elif not is_non_sum and not is_pct_col and not unparsed_other:
                        detail_stubs = [((body_rows[ri][0] or "").strip()) for ri in range(detail_end) if j < len(body_rows[ri]) and body_rows[ri][j] is not None]
                        num_with_stubs = [(st_s, pv) for st_s, pv in zip(detail_stubs, parsed_vals) if pv is not None]
                        cand_sums = [col_sum]
                        has_subtotals = any(re.match(r'^(?:golongan\s+[ivx]+|sub\s*total|kelompok\s+[a-z0-9]|jumlah\s+[a-z0-9])', s, re.I) for s in detail_stubs)
                        numbered_vals = [pv for st_s, pv in num_with_stubs if re.match(r'^\d+[\.\)]\s*', st_s)]
                        non_sub_vals = [pv for st_s, pv in num_with_stubs if not re.match(r'^(?:golongan\s+[ivx]+|sub\s*total|kelompok\s+[a-z0-9]|jumlah\s+[a-z0-9])', st_s, re.I)]
                        sub_only_vals = [pv for st_s, pv in num_with_stubs if re.match(r'^(?:golongan\s+[ivx]+|sub\s*total|kelompok\s+[a-z0-9]|jumlah\s+[a-z0-9])', st_s, re.I)]
                        if has_subtotals:
                            if non_sub_vals:
                                cand_sums.append(sum(non_sub_vals))
                            if sub_only_vals:
                                cand_sums.append(sum(sub_only_vals))
                        if len(numbered_vals) >= 4 and len(numbered_vals) < len(num_vals):
                            cand_sums.append(sum(numbered_vals))

                        best_sum = min(cand_sums, key=lambda cs: abs(cs - tot_val))
                        diff = abs(best_sum - tot_val)
                        # Account for floating-point rounding on decimals
                        has_decimals = any("," in v for v in raw_cells)
                        tol = max(0.05 * len(num_vals), 0.15) if has_decimals else 0.01
                        if has_dots_row and diff <= tol and tot_val > 0:
                            auditor._add(
                                stage, sec, "mayor", pno, pbk,
                                "Validasi Simbol & Total Tabel",
                                f"Baris '...' Memerlukan Verifikasi Total pada {t_lbl} Kolom ({j+1})",
                                f"Pada {t_lbl} (PDF Hal {pno}), terdapat baris rincian bertanda '...' (data tidak tersedia), namun nilai Total ({tot_raw}) tepat sama dengan penjumlahan baris terisi ({best_sum:g}).",
                                "Konfirmasikan apakah rincian '...' seharusnya bernilai nol ('–') atau memang bagian wilayah lain yang sudah tercakup di baris lain dengan catatan penjelas.",
                                rule_id="PUP-X01", matched_text=str(tot_raw)
                            )
                        elif not has_dots_row and diff > tol and best_sum > 0:
                            auditor._add(
                                stage, sec, "kritis", pno, pbk,
                                "Rekonsiliasi Matematika Baris vs Total",
                                f"Selisih Penjumlahan Baris vs Total pada {t_lbl} Kolom ({j+1})",
                                f"Penjumlahan rincian pada {t_lbl} (PDF Hal {pno}) kolom '{col_headers[j] or f'({j+1})'}' menghasilkan {best_sum:,.2f}, berbeda dengan baris Total yang tercetak '{tot_raw}'.",
                                f"Koreksi penjumlahan rincian atau baris Total pada {t_lbl} kolom ({j+1}).",
                                rule_id="PUP-X01", matched_text=str(tot_raw)
                            )

                # Check C: Right-alignment consistency inside numeric column (4.4.2.6.h Pedoman)
                col_x1_list = []
                for ri in range(len(body_rows)):
                    if j < len(body_coords) and j < len(body_coords[ri]) and body_coords[ri][j] is not None:
                        _, cwords = body_coords[ri][j]
                        if cwords and parse_bps_number(" ".join(w[4] for w in cwords)) is not None:
                            col_x1_list.append(max(w[2] for w in cwords))
                if len(col_x1_list) >= 3:
                    spread_x1 = max(col_x1_list) - min(col_x1_list)
                    # Check if aligned center/left inconsistently relative to the total or most cells (> 6pt jitter)
                    med_x1 = sorted(col_x1_list)[len(col_x1_list) // 2]
                    outliers = [x for x in col_x1_list if abs(x - med_x1) >= 6.0]
                    if outliers and spread_x1 >= 7.5:
                        align_bad_cols.append(f"kolom ({j+1})")

            if align_bad_cols and not tb["is_continuation"]:
                auditor._add(
                    stage, sec, "minor", pno, pbk,
                    "Tata Letak & Perataan Tabel",
                    f"Perataan Kanan Angka Tidak Seragam pada {t_lbl}",
                    f"Pada {t_lbl} (PDF Hal {pno}), batas kanan deretan angka tidak sejajar konsisten pada {', '.join(align_bad_cols[:4])}. Sesuai Pedoman BPS 2023 (hlm. 96 poin 6h), isian tabel berupa angka wajib dibuat rata kanan (dengan right indent).",
                    f"Samakan tabulasi rata kanan (right align + right indent) pada {', '.join(align_bad_cols[:4])} {t_lbl}.",
                    rule_id="PUP-D04", matched_text=t_lbl
                )

            # 4. Copy-paste row cloning detection (>= 3 consecutive identical non-trivial multi-column numeric rows; skip time-series year columns)
            is_timeseries_hdr = len(re.findall(r'\b20[12]\d\b', " ".join(col_headers))) >= 2
            consec_run = []
            prev_sig = None
            if not is_timeseries_hdr and ncols >= 4:
                for ri in range(detail_end):
                    r = body_rows[ri]
                    if len(r) < 4:
                        continue
                    sig = tuple((r[c] or "").strip() for c in range(1, min(len(r), 6)))
                    sig_nums = [parse_bps_number(x) for x in sig if x not in {"", "-", "–", "—", "...", "..", "…"}]
                    sig_nums = [x for x in sig_nums if x is not None and x > 0]
                    is_nontrivial = (
                        len(sig_nums) >= 3
                        and sum(sig_nums) >= 10
                        and any(x >= 2 for x in sig_nums)
                        and all(r[c] is not None for c in range(1, min(len(r), 4)))
                    )
                    if is_nontrivial and sig == prev_sig:
                        consec_run.append((ri, (r[0] or "").strip()))
                    else:
                        if len(consec_run) >= 3:
                            break
                        consec_run = [(ri, (r[0] or "").strip())] if is_nontrivial else []
                        prev_sig = sig
            if len(consec_run) >= 3:
                stubs = ", ".join(s for _, s in consec_run[:4] if s)
                auditor._add(
                    stage, sec, "kritis", pno, pbk,
                    "Integritas Tabulasi Data",
                    f"Indikasi Kloning / Duplikasi Baris Salin-Tempel pada {t_lbl}",
                    f"Pada {t_lbl} (PDF Hal {pno}) terdeteksi {len(consec_run)} baris wilayah berturut-turut ({stubs}) memiliki deretan nilai numerik identik.",
                    "Verifikasi kembali data rincian per wilayah dari sumber primer untuk memastikan bukan kelalaian salin-tempel.",
                    rule_id="PUP-B06", matched_text=consec_run[0][1] or t_lbl
                )

        # 5. Sex ratio check when Male, Female, and Sex Ratio columns coexist on a table
        hdrs_low = [h.lower() for h in col_headers]
        male_c = next((idx for idx, h in enumerate(hdrs_low) if ("laki-laki" in h or "male" in h) and "perempuan" not in h and "rasio" not in h), None)
        fem_c = next((idx for idx, h in enumerate(hdrs_low) if ("perempuan" in h or "female" in h) and "laki" not in h and "rasio" not in h), None)
        sr_c = next((idx for idx, h in enumerate(hdrs_low) if "rasio jenis kelamin" in h or "sex ratio" in h), None)
        if male_c is not None and fem_c is not None and sr_c is not None and tnum not in sex_ratio_tables_seen:
            sr_mismatches = []
            for ri in range(len(body_rows)):
                r = body_rows[ri]
                if max(male_c, fem_c, sr_c) >= len(r):
                    continue
                mv = parse_bps_number(r[male_c])
                fv = parse_bps_number(r[fem_c])
                srv = parse_bps_number(r[sr_c])
                if mv and fv and fv > 0 and srv and srv > 20:
                    calc = (mv / fv) * 100.0
                    if abs(calc - srv) > 0.6:
                        sr_mismatches.append(f"{(r[0] or '').strip()}: tercetak {srv:g}, hitung={calc:.2f}")
            if sr_mismatches:
                sex_ratio_tables_seen.add(tnum)
                auditor._add(
                    stage, sec, "mayor", pno, pbk,
                    "Kaidah Indikator Kependudukan",
                    f"Ketidaksinkronan Perhitungan Rasio Jenis Kelamin pada {t_lbl}",
                    f"Pada {t_lbl} (PDF Hal {pno}), formula (Laki-laki / Perempuan) × 100 menghasilkan nilai berbeda dengan kolom Rasio Jenis Kelamin: {'; '.join(sr_mismatches[:3])}.",
                    "Hitung ulang nilai rasio jenis kelamin sesuai rumus baku BPS = (L/P) × 100.",
                    rule_id="PUP-B04", matched_text=t_lbl
                )

        # 6. Vertical gridlines check (Pedoman 4.4.2: hindari garis vertikal)
        if tb["inner_vlines"] >= 4 and len(body_rows) >= 3:
            auditor._add(
                stage, sec, "minor", pno, pbk,
                "Format Tabel Terbuka BPS (3 Garis Horizontal)",
                f"Tabel {tnum} Menggunakan Garis Pembatas Vertikal",
                f"Pada {t_lbl} (PDF Hal {pno}) terdeteksi {tb['inner_vlines']} garis vertikal pembatas kolom. Sesuai Pedoman BPS 2023 (hlm. 90), tabel statistik tidak berwarna menggunakan model terbuka 3 garis horizontal tanpa garis vertikal.",
                "Hapus garis pembatas vertikal kolom pada tabel statistik di InDesign.",
                rule_id="PUP-D04", matched_text=t_lbl
            )

        # 7. Table trailing notes, sources & superscript validation (Pedoman 4.4.2.7-8 + Excel)
        pt = auditor.pages_text[pno - 1]
        has_src, src_txt, cat_txt, note_before_src = _collect_table_notes_and_sources(pt)
        # Check if table continues onto next 1-2 pages (split wide/multi-page table places Sumber on final page)
        continues_forward = False
        if not has_src and not tb["is_continuation"]:
            for next_p in range(pno + 1, min(auditor.total_pages + 1, pno + 4)):
                pt_nxt = auditor.pages_text[next_p - 1]
                nxt_tbs = tables_by_page.get(next_p, [])
                has_lanj = bool(re.search(rf'(?:Lanjutan\s+Tabel|Continued\s+Table)\s*{re.escape(tnum) if tnum != "?" else ""}', pt_nxt, re.IGNORECASE))
                has_same_tnum = any((nt["tnum"] == tnum and tnum != "?") for _, nt in nxt_tbs)
                starts_without_new_tbl = bool(nxt_tbs and not re.search(r'(?m)^[ \t]*(?:Tabel|Table)?\s*\d+\.\d+', pt_nxt[:350]))
                if has_lanj or has_same_tnum or (next_p == pno + 1 and starts_without_new_tbl):
                    if re.search(r'(?:Sumber|Source)\s*:', pt_nxt, re.IGNORECASE):
                        continues_forward = True
                        break
                else:
                    break

        if not tb["is_continuation"] and not continues_forward:
            if not has_src:
                auditor._add(
                    stage, sec, "mayor", pno, pbk,
                    "Kelengkapan Sumber Data Tabel",
                    f"Keterangan Sumber Data Tidak Ditemukan pada {t_lbl}",
                    f"Pada {t_lbl} (PDF Hal {pno}) tidak terdeteksi baris 'Sumber/Source:' di bawah badan tabel (Pedoman BPS 2023 hlm. 97).",
                    "Cantumkan sumber resmi data pada bagian bawah garis penutup tabel.",
                    rule_id="PUP-D05", matched_text=t_lbl
                )
            elif not note_before_src:
                auditor._add(
                    stage, sec, "minor", pno, pbk,
                    "Struktur Catatan & Sumber Tabel",
                    f"Posisi 'Catatan:' Berada di Bawah 'Sumber:' pada {t_lbl}",
                    f"Pada {t_lbl} (PDF Hal {pno}), baris 'Catatan:' muncul setelah baris 'Sumber:'. Sesuai Pedoman BPS 2023 (hlm. 97), Catatan harus diletakkan di bawah tabel SEBELUM Sumber.",
                    "Pindahkan posisi baris 'Catatan:' ke atas baris 'Sumber:'.",
                    rule_id="PUP-D05", matched_text="Catatan"
                )

        # Check repetitive generic note ('Catatan: ...' explaining '...' or '-' already in Penjelasan Umum)
        if cat_txt:
            norm_cat = re.sub(r'\s+', ' ', cat_txt.lower())[:90]
            if any(k in norm_cat for k in ["data tidak tersedia", "tidak ada atau nol", "angka sementara", "pembulatan"]) and ("..." in pu_text or "pembulatan" in pu_text):
                seen_repeated_notes.setdefault(norm_cat, []).append((pno, t_lbl))

        # Check superscript digits/markers (¹²³) on table header missing matching footnote text
        hdr_sup = re.findall(r'(?:[A-Za-z]|20\d{2})([¹²³1-3])\b', " ".join(col_headers))
        for sup in hdr_sup:
            norm_s = sup.translate(str.maketrans("¹²³", "123"))
            has_expl = bool(re.search(rf'(?:Catatan|Note|Sumber|Source)[\s\S]{{0,300}}(?:^|\s){norm_s}(?:\s|\)|[A-Za-z])', pt, re.IGNORECASE))
            if not has_expl:
                auditor._add(
                    stage, sec, "mayor", pno, pbk,
                    "Kelengkapan Catatan Superskrip Tabel",
                    f"Superskrip '{sup}' pada Kepala Kolom {t_lbl} Tidak Memiliki Catatan Penjelas",
                    f"Kepala kolom {t_lbl} (PDF Hal {pno}) mencantumkan penanda superskrip '{norm_s}', namun di bawah tabel tidak ditemukan catatan kaki bernomor '{norm_s}'.",
                    f"Tambahkan keterangan catatan kaki nomor '{norm_s}' di bawah tabel sebelum Sumber, atau hapus superskrip jika tidak diperlukan.",
                    rule_id="PUP-D05", matched_text=t_lbl
                )
                break

    if len(seen_repeated_notes) > 0:
        for _, occs in seen_repeated_notes.items():
            if len(occs) >= 3:
                pgs = [p for p, _ in occs]
                first_p, first_lbl = occs[0]
                stage, sec = auditor._get_stage_and_section_for_page(first_p)
                auditor._add(
                    stage, sec, "minor", first_p, auditor._get_page_book(first_p, "-"),
                    "Efisiensi Catatan Tabel (Pedoman 4.4.2.7c)",
                    f"Pengulangan 'Catatan:' Simbol Standar pada {len(occs)} Tabel (Sudah Ada di Penjelasan Umum)",
                    f"Catatan definisi simbol standar ('...'/'–'/pembulatan) diulang pada {len(occs)} halaman tabel (PDF Hal {', '.join(map(str, pgs[:6]))}...). Sesuai Pedoman BPS 2023 hlm. 97 poin 7c, catatan seragam cukup dijelaskan pada Penjelasan Umum/Teknis.",
                    "Pertimbangkan meringkas atau menghapus pengulangan 'Catatan:' definisi simbol umum yang sudah dimuat pada Penjelasan Umum.",
                    rule_id="PUP-D05", matched_text="Catatan"
                )


def audit_vector_charts_and_raster_visuals(auditor):
    """
    Compare vector figure values (Gambar X.Y) with matching chapter tables (Tabel X.Y) locally,
    and inventory raster-only visual pages requiring focused human visual check.
    """
    st = auditor.structure
    first_ch = st.get("first_chapter_page") or 23
    bib_start = min(st.get("bib_pages") or [auditor.total_pages])
    tables = getattr(auditor, "extracted_tables", [])

    # Index body tables by (chapter_num, numeric_values_set, normalized_title_words)
    tables_by_ch = {}
    for tb in tables:
        if not tb["tnum"] or tb["is_continuation"]:
            continue
        ch_m = re.match(r'^(\d+)\.', tb["tnum"])
        if not ch_m:
            continue
        ch_num = int(ch_m.group(1))
        title_words = set(re.findall(r'[a-z]{4,}', (tb["ttitle"] or "").lower())) - {"menurut", "kecamatan", "desa", "kelurahan", "kabupaten", "kota", "dalam", "district", "by", "in", "of", "the", "and"}
        # Last numeric column values from table (excluding total row)
        rows = tb["rows"]
        col_nums = []
        if len(rows) >= 3:
            last_col = len(rows[-1]) - 1
            for r in rows[1:]:
                c0 = (r[0] or "").strip().lower()
                if c0.startswith(("jumlah", "total")):
                    continue
                if last_col >= 1 and last_col < len(r):
                    v = parse_bps_number(r[last_col])
                    if v is not None:
                        col_nums.append((c0, v, r[last_col]))
        tables_by_ch.setdefault(ch_num, []).append((tb, title_words, col_nums))

    raster_visual_pages = []
    for pno in range(first_ch, bib_start):
        p_idx = pno - 1
        if not (0 <= p_idx < len(auditor.pages_text)):
            continue
        pt = auditor.pages_text[p_idx]
        if "DAFTAR GAMBAR" in pt.upper() or "LIST OF FIGURES" in pt.upper():
            continue
        if re.search(r'(?:^|\n)\s*Tabel\s+\d+\.\d+|\bTable\b', pt):
            continue

        # Identify figure caption (Gambar X.Y or X.Y ... Sumber/Source)
        m_fig = re.search(r'(?:Gambar|Figure)?\s*(\d+\.\d+)\s+([^\n]{8,120}(?:\n[^\n]{4,100})?)', pt)
        if not m_fig or ("sumber" not in pt.lower() and "source" not in pt.lower()):
            # Check Infografis/chart raster-only page inside chapters
            if getattr(auditor, "page_image_counts", [0] * auditor.total_pages)[p_idx] > 0 and len(pt.strip()) < 150 and pno not in [c["start"] for c in st.get("chapters", [])]:
                raster_visual_pages.append((pno, "Infografis / Halaman Gambar Raster"))
            continue

        fnum = m_fig.group(1)
        ftitle = re.sub(r'\s+', ' ', m_fig.group(2)).strip()
        ch_num = int(fnum.split('.')[0])
        stage, sec = auditor._get_stage_and_section_for_page(pno)
        pbk = auditor._get_page_book(pno, "-")

        # Extract numeric labels located inside main graphic frame (20%..85% page height)
        ph = auditor.pages_rect[p_idx][1] if p_idx < len(auditor.pages_rect) else 595.3
        chart_vals = []
        for b in auditor.pages_blocks[p_idx]:
            for l in b.get("lines", []):
                if abs(l.get("dir", (1.0, 0.0))[0] - 1.0) > 0.05:
                    continue
                y0 = l.get("bbox", [0, 0, 0, 0])[1]
                if not (0.18 * ph <= y0 <= 0.85 * ph):
                    continue
                line_s = "".join(s.get("text", "") for s in l.get("spans", [])).strip()
                if line_s.startswith(("Sumber", "Source", fnum)):
                    continue
                for tok in line_s.split():
                    v = parse_bps_number(tok.rstrip('%'))
                    if v is not None and v != float(auditor.pub_year) and not (2018 <= v <= 2027 and float(int(v)) == v):
                        chart_vals.append(v)

        # If vector chart has numbers, try matching best chapter table by title keyword overlap
        fig_words = set(re.findall(r'[a-z]{4,}', ftitle.lower())) - {"menurut", "kecamatan", "desa", "kelurahan", "kabupaten", "kota", "dalam", "district", "by", "in", "of", "the", "and"}
        cand_tables = tables_by_ch.get(ch_num, [])
        if len(chart_vals) >= 3 and cand_tables and fig_words:
            best = max(cand_tables, key=lambda x: len(fig_words & x[1]))
            tb_match, t_words, col_nums = best
            if len(fig_words & t_words) >= 2 and len(col_nums) >= 3:
                # Compare non-zero table latest column values vs chart numbers
                chart_set = set(round(x, 2) for x in chart_vals)
                mismatches = []
                for row_lbl, tv, raw_tv in col_nums:
                    tv_r = round(tv, 2)
                    if tv_r in chart_set:
                        continue
                    # Allow chart rounding only if flagged as rounding diff (e.g. 1.92 -> 2)
                    if round(tv) in chart_set and abs(tv - round(tv)) >= 0.02:
                        mismatches.append(f"'{row_lbl[:20]}': grafik={round(tv)} vs tabel={raw_tv}")
                if mismatches:
                    auditor._add(
                        stage, sec, "mayor", pno, pbk,
                        "Validasi Grafik Vektor vs Tabel",
                        f"Perbedaan Angka Penyajian Gambar {fnum} vs Tabel {tb_match['tnum']}",
                        f"Grafik Gambar {fnum} (PDF Hal {pno}) menampilkan angka pembulatan yang berbeda dari Tabel {tb_match['tnum']} (PDF Hal {tb_match['page_pdf']}): {'; '.join(mismatches[:3])}.",
                        f"Selaraskan presisi angka label grafik Gambar {fnum} dengan Tabel {tb_match['tnum']}.",
                        rule_id="PUP-D03", matched_text=f"Gambar {fnum}"
                    )
        elif getattr(auditor, "page_image_counts", [0] * auditor.total_pages)[p_idx] > 0 and len(chart_vals) < 3:
            raster_visual_pages.append((pno, f"Gambar {fnum}"))

    if raster_visual_pages:
        pgs_lbl = ", ".join(f"Hal {p} ({lbl})" for p, lbl in raster_visual_pages[:5])
        first_p = raster_visual_pages[0][0]
        stage, sec = auditor._get_stage_and_section_for_page(first_p)
        auditor._add(
            stage, sec, "minor", first_p, auditor._get_page_book(first_p, "-"),
            "Checklist Verifikasi Visual Terfokus",
            f"Grafik / Peta / Infografis Berbentuk Gambar Raster ({len(raster_visual_pages)} Halaman)",
            f"Terdapat {len(raster_visual_pages)} halaman berisi gambar raster tanpa lapisan teks angka vektor ({pgs_lbl}). Kesesuaian angka, legenda, atau keutuhan logo di dalam gambar raster memerlukan pemeriksaan visual petugas.",
            "Lakukan peninjauan visual singkat khusus pada halaman raster tersebut terhadap tabel sumber dan keutuhan grafis.",
            rule_id="PUP-D03", matched_text=raster_visual_pages[0][1]
        )


def audit_narrative_cross_checks(auditor):
    """
    Universal local checks comparing narrative prose (Ulasan ID vs Description EN,
    prose vs chapter tables, and cross-table totals) without hardcoded kecamatan text.
    """
    st = auditor.structure
    tables = getattr(auditor, "extracted_tables", [])

    # Build quick chapter numeric index from clean tables
    ch_table_facts = {}  # ch_num -> {'village_counts': set, 'max_area_row': ..., 'table_nums': set, 'total_vals': ...}
    for tb in tables:
        if not tb["tnum"] or tb["is_continuation"]:
            continue
        ch_m = re.match(r'^(\d+)\.', tb["tnum"])
        if not ch_m:
            continue
        ch_num = int(ch_m.group(1))
        rows = tb["rows"]
        if len(rows) < 3:
            continue
        facts = ch_table_facts.setdefault(ch_num, {"row_numbers": [], "stubs": {}, "totals": []})
        # Capture all clean stubs + their numeric values per row
        for r in rows[1:]:
            c0 = (r[0] or "").strip()
            c0_low = re.sub(r'^(?:desa|kelurahan|upt)\s+', '', c0.lower()).strip()
            row_nums = []
            for j in range(1, len(r)):
                v = parse_bps_number(r[j])
                if v is not None:
                    row_nums.append((v, (r[j] or "").strip(), (rows[0][j] or "") if j < len(rows[0]) else ""))
            if re.match(r'^(?:jumlah|total)\b', c0.lower()):
                facts["totals"].append((tb["tnum"], row_nums))
            elif c0_low and row_nums:
                facts["stubs"].setdefault(c0_low, []).append((tb["tnum"], tb["page_pdf"], row_nums))

    # 1. Inspect every chapter's Ulasan / Description pages
    for ch in st.get("chapters", []):
        ch_num = ch["chapter"]
        for pno in range(ch["start"], min(ch["end"], ch["start"] + 6) + 1):
            p_idx = pno - 1
            if not (0 <= p_idx < len(auditor.pages_text)):
                continue
            pt = auditor.pages_text[p_idx]
            if not re.search(r'\b(?:ULASAN|DESCRIPTION|Teks Ulasan)\b', pt) and pno > ch["start"] + 4:
                continue

            # Check template placeholders anywhere in prose ([number], x Pharmacies, ABC Village, xxx)
            m_ph = re.search(r'(\[\s*number\s*\]|\bABC\s+(?:Village|District)|(?<!\w)x\s+(?:Pharmacies|Villages|Districts|Schools)\b|\bxx+\b)', pt, re.IGNORECASE)
            if m_ph and not re.search(r'ISSN|Katalog|https?:', m_ph.group(0), re.I):
                auditor._add(
                    ch["stage"], ch["section"], "kritis", pno, auditor._get_page_book(pno, "-"),
                    "Residu Template Narasi",
                    f"Placeholder Template Belum Diisi ('{m_ph.group(1)}')",
                    f"Pada {ch['section']} (PDF Hal {pno}), teks narasi masih memuat placeholder draf template '{m_ph.group(1)}' yang belum diganti data aktual.",
                    f"Ganti placeholder '{m_ph.group(1)}' dengan angka atau nama wilayah sebenarnya sesuai tabel.",
                    rule_id="PUP-K01", matched_text=m_ph.group(1)
                )

            # Check Indonesian month/admin words leaking into italic/English lines
            pw = auditor.pages_rect[p_idx][0] if p_idx < len(auditor.pages_rect) else 419.5
            id_tokens, en_tokens = [], []
            for b in auditor.pages_blocks[p_idx]:
                for l in b.get("lines", []):
                    if abs(l.get("dir", (1.0, 0.0))[0] - 1.0) > 0.05:
                        continue
                    spans = l.get("spans", [])
                    ltxt = "".join(s.get("text", "") for s in spans).strip()
                    if not ltxt or len(ltxt) < 8 or "http" in ltxt.lower():
                        continue
                    x_mid = (l["bbox"][0] + l["bbox"][2]) / 2.0
                    is_it = sum(len(s.get("text", "")) for s in spans if auditor._is_span_italic(s)) > len(ltxt) * 0.7
                    loc_kind = "en" if (is_it or x_mid > pw * 0.52) else "id"
                    nums = [parse_bps_number(m.group(0), locale=loc_kind) for m in re.finditer(r'\b\d+(?:[.,]\d+)*\b', ltxt)]
                    nums = [n for n in nums if n is not None and not (2015 <= n <= 2030 and float(int(n)) == n)]
                    if loc_kind == "en":
                        en_tokens.extend(nums)
                        # Check Indonesian month leakage in English column
                        m_id_mo = re.search(r'\b(Januari|Februari|Maret|Mei|Juni|Juli|Agustus|Oktober|Desember)\b', ltxt)
                        if m_id_mo and not re.search(r'BPS|Statistik|No\.|UU\b', ltxt):
                            auditor._add(
                                ch["stage"], ch["section"], "minor", pno, auditor._get_page_book(pno, "-"),
                                "Konsistensi Dwibahasa",
                                f"Nama Bulan Bahasa Indonesia ('{m_id_mo.group(1)}') pada Teks Bahasa Inggris",
                                f"Pada kolom bahasa Inggris (PDF Hal {pno}) tertulis bulan '{m_id_mo.group(1)}' yang belum diterjemahkan ke bahasa Inggris.",
                                f"Terjemahkan nama bulan '{m_id_mo.group(1)}' ke bahasa Inggris.",
                                rule_id="PUP-R03", matched_text=m_id_mo.group(1)
                            )
                    else:
                        id_tokens.extend(nums)

            # Check Ulasan ID vs EN numerical mismatch on same narrative page
            if "\n" in pt and ("ULASAN" in pt.upper() or "DESCRIPTION" in pt.upper()) and len(id_tokens) >= 2 and len(en_tokens) >= 2:
                id_set = set(round(x, 2) for x in id_tokens)
                en_set = set(round(x, 2) for x in en_tokens)
                only_id = sorted(id_set - en_set)
                only_en = sorted(en_set - id_set)
                # Filter out subtle minor phrasing counts if big significant number differs
                sig_diff_id = [x for x in only_id if x >= 10 or (x != int(x) and x > 0)]
                sig_diff_en = [x for x in only_en if x >= 10 or (x != int(x) and x > 0)]
                if sig_diff_id and sig_diff_en:
                    auditor._add(
                        ch["stage"], ch["section"], "kritis", pno, auditor._get_page_book(pno, "-"),
                        "Validasi Silang Narasi ID vs EN",
                        f"Perbedaan Angka pada Narasi Indonesia vs Inggris ({sig_diff_id[0]:g} vs {sig_diff_en[0]:g})",
                        f"Pada halaman Ulasan/Description {ch['section']} (PDF Hal {pno}), kolom bahasa Indonesia mencantumkan angka {', '.join(f'{x:g}' for x in sig_diff_id[:3])}, sedangkan kolom bahasa Inggris memuat angka berbeda ({', '.join(f'{x:g}' for x in sig_diff_en[:3])}).",
                        "Samakan angka statistik antara narasi bahasa Indonesia dan terjemahan bahasa Inggris.",
                        rule_id="PUP-X05", matched_text=str(sig_diff_id[0])
                    )

            # Check Narasi % unit confusion vs Table km² / count values (e.g. Tilamuta 61,44 km² called 61,44 persen)
            if "persen" in pt.lower() or "percent" in pt.lower():
                facts = ch_table_facts.get(ch_num, {})
                for m_pct in re.finditer(r'([A-Z][a-z]+(?:\s+[A-Z][a-z]+)?)\s+[^\n.]{0,60}?(\d+[.,]\d+)\s*(?:persen|percent|%)', pt):
                    d_name = m_pct.group(1).lower().strip()
                    p_val = parse_bps_number(m_pct.group(2))
                    if p_val is None or d_name not in facts.get("stubs", {}):
                        continue
                    for tnum, tpno, row_vals in facts["stubs"][d_name]:
                        for val, _, col_hdr in row_vals:
                            if abs(val - p_val) < 0.02 and ("km" in col_hdr.lower() or "luas" in col_hdr.lower()) and "%" not in col_hdr:
                                auditor._add(
                                    ch["stage"], ch["section"], "kritis", pno, auditor._get_page_book(pno, "-"),
                                    "Validasi Narasi vs Satuan Tabel",
                                    f"Angka '{m_pct.group(2)}' Tertukar Satuan dengan Persentase pada Ulasan",
                                    f"Narasi {ch['section']} (PDF Hal {pno}) menulis '{m_pct.group(1)}' sebesar '{m_pct.group(2)} persen', padahal pada Tabel {tnum} (Hal {tpno}) nilai {m_pct.group(2)} adalah satuan luas/absolut ({col_hdr}), bukan persentase.",
                                    f"Perbaiki kalimat narasi dan gunakan nilai persentase yang benar sesuai Tabel {tnum}.",
                                    rule_id="PUP-X05", matched_text=m_pct.group(2)
                                )
                                break
