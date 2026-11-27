"""
Additional Deterministic Pedoman BPS 2023 (Bab 4) & Reviewer Rules Checks (Zero API):
- Physical Pagination, Even Counts, Recto Chapter Starts & Subchapter Depth (4.1.2-4.1.5)
- Back Cover & Cross-Page ISSN Synchronization (4.2.3)
- Draft Color Spans & Clipped/Overflow Text Detection
- Sibling District Copy-Paste Leakage & Duplicate Territory Words
- Technical Concepts Sanity Check (Penjelasan Teknis)
- Full Y-Row TOC / List of Tables / List of Figures Synchronization & Sequence Checks
- Alphabetical & CMS Bibliography Validation (4.5.1)
- Repetitive Minor Finding Consolidator (keeps multi-page bboxes intact in `occurrences`)
"""

import re
from bps_reference_data import (
    ALL_GORONTALO_DISTRICTS,
    CORPUS_TYPO_LEXICON,
)


def inspect_physical_layout_and_pagination(auditor):
    """
    Pedoman BPS 2023 Subbab 4.1.2 - 4.1.5:
    - Total halaman bolak-balik genap (facing pages)
    - Jumlah halaman pendahuluan (Romawi) genap & <= halaman Arab
    - Halaman awal bab / pembatas bab berada di halaman ganjil (rekto)
    - Halaman Judul Utama (3), Katalog (4), Tim Penyusun (5) tanpa nomor halaman & running title
    - Subbab maksimal 3 tingkat dan tanpa tanda titik di akhir nomor ('1.1.' salah)
    - Hyphen block (>=3 tanda hubung berturut-turut di ujung baris narasi)
    """
    st = auditor.structure
    pbook_map = auditor.page_book_map

    # 1. Total halaman harus genap
    if auditor.total_pages % 2 != 0:
        auditor._add(
            2, "Struktur Fisik & Penomoran Halaman", "mayor", auditor.total_pages, "-",
            "Tata Letak & Penomoran (4.1.2)",
            f"Jumlah Total Halaman Buku Ganjil ({auditor.total_pages} Halaman)",
            f"Dokumen memiliki total {auditor.total_pages} halaman PDF (ganjil). Berdasarkan Pedoman Pembuatan Publikasi BPS 2023 (hlm. 45), publikasi format bolak-balik harus memiliki total halaman keseluruhan genap.",
            "Tambahkan 1 halaman kosong (misal sebelum kover belakang) agar jumlah total halaman PDF menjadi genap.",
            rule_id="PUP-K07", matched_text=f"{auditor.total_pages}"
        )

    # 2. Jumlah halaman pendahuluan (Romawi) harus genap dan <= halaman isi (Arab)
    chapters = st.get("chapters", [])
    first_body_pno = st["infografis_pages"][0] if st.get("infografis_pages") else (chapters[0]["start"] if chapters else None)
    if first_body_pno and first_body_pno >= 10:
        # Prelim begins at pno 3 (Halaman Judul Utama = i); pno 2 is blank verso after front cover
        roman_phys_count = first_body_pno - 3
        if roman_phys_count % 2 != 0:
            auditor._add(
                2, "Struktur Fisik & Penomoran Halaman", "mayor", first_body_pno - 1, pbook_map.get(first_body_pno - 1, "-"),
                "Penomoran Pendahuluan (4.1.3)",
                f"Jumlah Halaman Pendahuluan/Romawi Ganjil ({roman_phys_count} Halaman)",
                f"Bagian pendahuluan berakhir sebelum PDF Hal {first_body_pno} sehingga berjumlah {roman_phys_count} halaman (ganjil). Sesuai Pedoman BPS 2023 (hlm. 46), jumlah halaman pendahuluan harus genap agar batang tubuh dimulai pada halaman ganjil.",
                "Tambahkan halaman kosong genap di akhir bagian pendahuluan sebelum memasuki bagian isi/infografis.",
                rule_id="PUP-D01", matched_text=pbook_map.get(first_body_pno - 1, "Halaman")
            )

    # 3. Halaman pertama tiap bab (atau pembatas bab) wajib halaman fisik/rekto ganjil (4.1.3.7 & 4.1.5.3)
    for ch in chapters:
        sp = ch["start"]
        if sp % 2 == 0 and sp > 4:
            pbk = auditor._get_page_book(sp, "-")
            auditor._add(
                ch["stage"], ch["section"], "mayor", sp, pbk,
                "Penomoran Bab (4.1.3 & 4.1.5)",
                f"Awal {ch['label_short']} Dimulai pada Halaman Genap (PDF Hal {sp})",
                f"Awal atau pembatas {ch['label_short']} jatuh pada PDF Hal {sp} (halaman verso/genap, buku: {pbk}). Berdasarkan Pedoman BPS 2023 (hlm. 47 & 53), setiap bab baru wajib dimulai pada halaman ganjil (rekto).",
                f"Tambahkan halaman kosong di akhir bab sebelumnya agar {ch['label_short']} dimulai pada halaman ganjil.",
                rule_id="PUP-D01", matched_text=ch["label_short"]
            )

    # 4. Halaman Judul Utama (3), Katalog (4), Tim Penyusun (5) tidak boleh mencetak nomor halaman/running title
    for special_pno, label in [(3, "Halaman Judul Utama"), (4, "Halaman Katalog"), (st.get("compilers_page", 5), "Halaman Tim Penyusun")]:
        if 1 <= special_pno <= auditor.total_pages and special_pno in pbook_map:
            printed_num = pbook_map[special_pno]
            if printed_num in {"i", "ii", "iii", "iv", "v", "vi"}:
                auditor._add(
                    2, "Struktur Fisik & Penomoran Halaman", "minor", special_pno, printed_num,
                    "Penomoran Pendahuluan (4.1.3.9)",
                    f"Nomor Halaman '{printed_num}' Dicetak Visual pada {label}",
                    f"{label} (PDF Hal {special_pno}) mencetak nomor halaman '{printed_num}'. Berdasarkan Pedoman BPS 2023 (hlm. 47 poin 9), halaman judul utama, katalog, dan tim penyusun tetap dihitung namun tidak perlu dicantumkan nomor halamannya.",
                    f"Sembunyikan nomor halaman visual pada master {label} tanpa mengubah hitungan urutan romawi.",
                    rule_id="PUP-D01", matched_text=printed_num
                )

    # 5. Subbab depth > 3 atau nomor subbab diakhiri titik ('1.1.') (Pedoman 4.1.5.5-6)
    first_ch = st.get("first_chapter_page") or 23
    bib_start = min(st.get("bib_pages") or [auditor.total_pages])
    for pno in range(first_ch, bib_start):
        pt = auditor.pages_text[pno - 1]
        for ln in pt.splitlines():
            ls = ln.strip()
            if re.match(r'^\d+\.\d+\.\s+[A-Z]', ls) and not re.match(r'^Tabel|Table|Gambar|Figure', ls, re.I):
                m_dot = re.match(r'^(\d+\.\d+\.)', ls)
                st_p, sec_p = auditor._get_stage_and_section_for_page(pno)
                auditor._add(
                    st_p, sec_p, "minor", pno, auditor._get_page_book(pno, "-"),
                    "Hierarki Subbab (4.1.5)",
                    f"Tanda Titik Setelah Nomor Subbab ('{m_dot.group(1)}')",
                    f"Pada PDF Hal {pno} tertulis nomor subbab diakhiri titik ('{ls[:45]}'). Berdasarkan Pedoman BPS 2023 (hlm. 53 poin 6), tanda titik tidak digunakan setelah penomoran subbab.",
                    f"Hapus tanda titik akhir pada nomor subbab '{m_dot.group(1)}' menjadi '{m_dot.group(1).rstrip('.')}'.",
                    rule_id="PUP-R03", matched_text=m_dot.group(1)
                )
                break

    # 6. Deteksi hyphen block (>=3 baris berturut-turut berakhiran tanda hubung '-') (4.4.5.6.d)
    for pno in range(first_ch, bib_start):
        p_idx = pno - 1
        ph = auditor.pages_rect[p_idx][1] if p_idx < len(auditor.pages_rect) else 595.3
        run_hyphens = []
        for b in auditor.pages_blocks[p_idx]:
            for l in b.get("lines", []):
                if abs(l.get("dir", (1.0, 0.0))[0] - 1.0) > 0.05:
                    continue
                y0 = l.get("bbox", [0, 0, 0, 0])[1]
                if not (65 < y0 < ph - 55):
                    continue
                t = "".join(s.get("text", "") for s in l.get("spans", [])).strip()
                if len(t) >= 18 and t.endswith("-") and not t.endswith("--") and not re.search(r'[\.\d]-$', t):
                    run_hyphens.append(t[-15:])
                else:
                    if len(run_hyphens) >= 4:
                        st_p, sec_p = auditor._get_stage_and_section_for_page(pno)
                        auditor._add(
                            st_p, sec_p, "minor", pno, auditor._get_page_book(pno, "-"),
                            "Estetika Paragraf (4.4.5.6)",
                            f"Terdapat Hyphen Block ({len(run_hyphens)} Baris Berturut-turut) di Narasi",
                            f"Pada PDF Hal {pno} terdeteksi {len(run_hyphens)} baris berturut-turut berakhir dengan tanda hubung pemenggalan kata ('{' | '.join(run_hyphens[:3])}'). Sesuai Pedoman BPS 2023 (hlm. 103), block tanda hubung beruntun sebaiknya dihindari.",
                            "Atur ulang perataan/tracking paragraf di InDesign agar pemenggalan kata beruntun berkurang.",
                            rule_id="PUP-R03", matched_text=run_hyphens[0].strip()
                        )
                    run_hyphens = []


def inspect_back_cover_and_issn_sync(auditor):
    """
    Pedoman BPS 2023 Subbab 4.2.3 & Konsistensi ISSN Lintas Halaman (Kover Depan, Hal Judul, Katalog, Daftar Isi, Kover Belakang)
    """
    # 1. Cross-page ISSN check across all front pages + back cover
    issn_map = {}  # issn_norm -> list of page_pdf
    scan_pages = list(range(1, min(14, auditor.total_pages + 1))) + [auditor.total_pages]
    for pno in sorted(set(scan_pages)):
        pt = auditor.pages_text[pno - 1]
        for m in re.finditer(r'ISSN\s*:?\s*([0-9Xx]{4}\s*[\-–]\s*[0-9Xx]{3,4}[0-9Xx])', pt, re.IGNORECASE):
            code = re.sub(r'\s+|–', lambda mm: '-' if mm.group(0) == '–' else '', m.group(1)).upper()
            issn_map.setdefault(code, []).append(pno)

    if any('X' in k and k.count('X') >= 2 for k in issn_map):
        bad_k = [k for k in issn_map if k.count('X') >= 2][0]
        pg0 = issn_map[bad_k][0]
        auditor._add(
            3, auditor._section_cover_katalog(), "kritis", pg0, "-",
            "Kover & Katalog", f"Nomor ISSN Masih Placeholder ('{bad_k}')",
            f"Terdeteksi nomor ISSN placeholder '{bad_k}' pada PDF Hal {', '.join(map(str, issn_map[bad_k]))}.",
            "Ganti placeholder ISSN dengan nomor ISSN resmi terbitan.",
            rule_id="PUP-K05", matched_text=bad_k
        )
    elif len(issn_map) > 1:
        real_issns = {k: sorted(set(v)) for k, v in issn_map.items() if k.count('X') < 2}
        if len(real_issns) > 1:
            summary = "; ".join(f"ISSN {k} (PDF Hal {', '.join(map(str, pgs))})" for k, pgs in sorted(real_issns.items()))
            diff_pg = max(p for pgs in real_issns.values() for p in pgs)
            auditor._add(
                3, auditor._section_cover_katalog(), "kritis", diff_pg, auditor._get_page_book(diff_pg, "-"),
                "Konsistensi ISSN Lintas Halaman", "Inkonsistensi Nomor ISSN Antarhalaman Publikasi",
                f"Nomor ISSN berbeda antarbagian buku: {summary}. Seluruh halaman publikasi wajib mencantumkan nomor ISSN yang sama persis.",
                "Seragamkan nomor ISSN pada Kover Depan, Halaman Judul, Halaman Katalog, Daftar Isi, dan Kover Belakang.",
                rule_id="PUP-K05", matched_text=next(iter(real_issns.keys()))
            )

    # 2. Back cover inspection (last PDF page — catch leftover hidden placeholder layers like 'KABUPATEN/KOTA XXXXX')
    plast = auditor.pages_text[-1] if auditor.pages_text else ""
    last_pno = auditor.total_pages
    if "kabupaten/kota xxxxx" in plast.lower() or "xxxxx regency/municipality" in plast.lower():
        auditor._add(
            3, auditor._section_cover_katalog(), "kritis", last_pno, "-",
            "Residu Master Template Kover Belakang", "Terdeteksi Teks Layer Template Tersembunyi di Kover Belakang ('KABUPATEN/KOTA XXXXX')",
            f"Pada kover belakang (PDF Hal {last_pno}) masih terdapat teks sisa master template InDesign ('KABUPATEN/KOTA XXXXX' / '...bps.go.id').",
            "Buka panel Layers pada kover belakang di InDesign dan hapus seluruh objek teks placeholder 'XXXXX'.",
            rule_id="PUP-K01", matched_text="KABUPATEN/KOTA XXXXX"
        )


def inspect_draft_colors_and_clipped_text(auditor):
    """
    Detect leftover draft review highlights (#fcaf26 yellow or bright red review note spans)
    and truncated/overflowed English/Indonesian words near edges.
    """
    yellow_hits = []
    red_hits = []
    review_kw = re.compile(r'\b(?:catatan|revisi|hapus|perbaiki|ganti|salah|cek|tambahkan|ubah|note|check|fix)\b', re.I)
    for p_idx, blocks in enumerate(auditor.pages_blocks):
        pno = p_idx + 1
        for b in blocks:
            for l in b.get("lines", []):
                if abs(l.get("dir", (1.0, 0.0))[0] - 1.0) > 0.05:
                    continue
                for s in l.get("spans", []):
                    t = s.get("text", "").strip()
                    if not t or len(t) < 2 or "bps.go.id" in t.lower():
                        continue
                    col = s.get("color", 0)
                    r = (col >> 16) & 255
                    g = (col >> 8) & 255
                    b_c = col & 255
                    sz = float(s.get("size", 9))
                    # Bright yellow leftover master-template placeholders ('XXXXX', old template year on covers)
                    if col == 0xFCAF26 and ("XXXXX" in t or (pno <= 4 and re.search(r'\b20(?:1\d|2[0-3])\b', t))):
                        yellow_hits.append((pno, t[:45]))
                    # Bright red draft correction notes (body-sized multi-word sentences or explicit review markers)
                    elif 3 <= pno < auditor.total_pages and r >= 200 and g <= 50 and b_c <= 50 and 7.0 <= sz <= 13.0:
                        if not re.fullmatch(r'[\d\.,\-%]+', t) and not t.isupper():
                            if review_kw.search(t) or (len(t) >= 18 and " " in t and not re.search(r'\b(?:Tabel|Table|Sumber|Source|Gambar|Figure|BAB|Ulasan|Description)\b', t)):
                                red_hits.append((pno, t[:45]))

    if yellow_hits:
        p0, t0 = yellow_hits[0]
        auditor._add(
            3, auditor._section_cover_katalog(), "kritis", p0, auditor._get_page_book(p0, "-"),
            "Residu Master Template InDesign",
            f"Terdeteksi Teks Layer Template Tersembunyi Berwarna Kuning ('{t0}')",
            f"Ditemukan {len(yellow_hits)} objek teks layer sisa master template (mis. PDF Hal {p0}: '{t0}').",
            "Buka panel Layers di InDesign dan hapus seluruh layer teks tersembunyi/template lama.",
            rule_id="PUP-K01", matched_text=t0
        )

    if red_hits:
        p0, t0 = red_hits[0]
        st_p, sec_p = auditor._get_stage_and_section_for_page(p0)
        auditor._add(
            st_p, sec_p, "mayor", p0, auditor._get_page_book(p0, "-"),
            "Kebersihan Teks Final (Teks Merah)",
            f"Terdeteksi Teks Berwarna Merah Draf Pemeriksaan ({len(red_hits)} Kemunculan)",
            f"Ditemukan teks berwarna merah yang lazimnya merupakan catatan/koreksi pemeriksa yang belum dikembalikan ke warna standar (mis. PDF Hal {p0}: '{t0}').",
            "Periksa teks berwarna merah di InDesign dan kembalikan warna font teks isi menjadi hitam standar.",
            rule_id="PUP-B06", matched_text=t0
        )

    # Check cut-off words observed in corpus ('Communicatio', 'Transportatio', 'Agricultur', etc.)
    clipped_pats = [
        (r'\bCommunicatio\b(?![n])', "Communicatio", "Communication"),
        (r'\bTransportatio\b(?![n])', "Transportatio", "Transportation"),
        (r'\bPopulatio\b(?![n])', "Populatio", "Population"),
        (r'\bAgricultur\b(?![ae])', "Agricultur", "Agriculture"),
        (r'\bAdministratio\b(?![n])', "Administratio", "Administration"),
        (r'\bEducatio\b(?![n])', "Educatio", "Education"),
        (r'\bFacilitie\b(?![s])', "Facilitie", "Facilities"),
    ]
    for p_idx, pt in enumerate(auditor.pages_text):
        pno = p_idx + 1
        for pat, wrong_w, fix_w in clipped_pats:
            if re.search(pat, pt):
                st_p, sec_p = auditor._get_stage_and_section_for_page(pno)
                auditor._add(
                    st_p, sec_p, "mayor", pno, auditor._get_page_book(pno, "-"),
                    "Teks Terpotong Kotak Teks (Overflow)",
                    f"Kata Terpotong di Tepi Kotak Teks ('{wrong_w}')",
                    f"Pada PDF Hal {pno} tertulis kata terpotong '{wrong_w}' akibat batas text frame terlalu sempit. Seharusnya utuh '{fix_w}'.",
                    f"Lebarkan kotak teks (text frame) di InDesign agar kata '{fix_w}' tampil penuh.",
                    rule_id="PUP-X02", matched_text=wrong_w
                )
                break


def inspect_sibling_district_leaks(auditor):
    """
    Detect copy-paste contamination where another district name (of the 77 districts in Gorontalo)
    appears in Cover, Catalog, Preface, TOC, Ulasan, Table Titles, or Sources (outside boundary context).
    """
    profile = getattr(auditor, "profile", {})
    target = (profile.get("target_district") or "").lower().strip()
    if not target:
        return

    boundary_ctx_pat = re.compile(
        r'(?:berbatasan|batas[\s\-–]+batas|batas\s+wilayah|sebelah\s+(?:utara|selatan|barat|timur)|(?:utara|selatan|barat|timur)\s*[:\-–]|border(?:ed|ing)?\s+(?:with|by)|boundaries\s+as\s+follows|(?:north|south|east|west)\s*[:\-–]?\w*)',
        re.IGNORECASE
    )

    for d_low, (d_code, d_canon) in ALL_GORONTALO_DISTRICTS.items():
        if d_low == target or d_low in target or target in d_low:
            continue
        # Skip single words identical to regency/city names unless explicitly phrased 'Kecamatan X' or 'X District'
        is_ambiguous_regency = d_low in {"gorontalo", "bone", "limboto", "kabila", "telaga"}
        # Match 'Kecamatan X' or 'X District' (never 'X Subdistrict' when referring to Kelurahan/Desa!)
        pat_explicit = re.compile(
            rf'(?:\bKecamatan\s+{re.escape(d_canon)}\b|\b{re.escape(d_canon)}\s+District\b|\b(?:in|di)\s+Kecamatan\s+{re.escape(d_canon)}\b)',
            re.IGNORECASE
        )
        pat_subdist = re.compile(rf'\b{re.escape(d_canon)}\s+Subdistrict\b', re.IGNORECASE)
        pat_standalone = re.compile(rf'\b{re.escape(d_canon)}\b', re.IGNORECASE)

        for p_idx, pt in enumerate(auditor.pages_text):
            pno = p_idx + 1
            if pno == auditor.total_pages:
                continue
            # Administrative boundary or distance pages in Ch. 1 legitimately list neighbor districts
            is_geo_boundary_page = bool(re.search(
                r'(?:Batas\s+Wilayah|batas[\s\-–]+batas|Administrative\s+Borders|boundaries\s+as\s+follows|Berbatasan\s+dengan|Jarak\s+(?:Dari|Ke|Antar)|Distance\s+(?:From|Between))',
                pt, re.IGNORECASE
            ))
            lines_pg = pt.splitlines()
            for idx_ln, ln in enumerate(lines_pg):
                ls = ln.strip()
                if not ls or "http" in ls.lower() or ("kabupaten " + d_low) in ls.lower():
                    continue
                if any(org in ls.lower() for org in ("bps kabupaten", "bps kota", "bps-statistics")):
                    continue
                ctx_win = "\n".join(lines_pg[max(0, idx_ln - 6):min(len(lines_pg), idx_ln + 3)])
                # Skip Kelurahan/Desa references (e.g. Kelurahan Pulubala / Paguyaman Subdistrict Office)
                is_kelurahan_ctx = bool(re.search(r'(?:Kelurahan|Desa|Subdistrict\s+Office|Kantor\s+Lurah)', ctx_win, re.IGNORECASE))
                ls_chk = re.sub(
                    r'\b(?:Bone\s+Bolango|Gorontalo\s+Utara|Gorontalo\s+Regency|Gorontalo\s+Municipality|Kabila\s+Bone|Telaga\s+Biru|Telaga\s+Jaya|Talaga\s+Jaya|Limboto\s+Barat)\b',
                    '', ls, flags=re.IGNORECASE
                )
                m_hit = pat_explicit.search(ls_chk)
                if not m_hit and not is_kelurahan_ctx:
                    m_hit = pat_subdist.search(ls_chk)
                if not m_hit and not is_ambiguous_regency and not is_kelurahan_ctx and len(d_canon) >= 6:
                    if re.search(r'(?:Sumber|Source|Dalam Angka|in Figures)', ls_chk, re.I) or pno <= 12:
                        m_hit = pat_standalone.search(ls_chk)
                if m_hit:
                    if boundary_ctx_pat.search(ctx_win) or (is_geo_boundary_page and not re.search(r'(?:Sumber|Source)\s*:', ls, re.I)):
                        continue
                    st_p, sec_p = auditor._get_stage_and_section_for_page(pno)
                    auditor._add(
                        st_p, sec_p, "kritis", pno, auditor._get_page_book(pno, "-"),
                        "Residu Salin-Tempel Wilayah Lain",
                        f"Tertulis Nama Kecamatan Lain ('{m_hit.group(0)}') pada Publikasi {target.title()}",
                        f"Pada PDF Hal {pno} ditemukan penyebutan '{m_hit.group(0)}' di konteks: \"{ls[:100]}\", yang mengindikasikan sisa salin-tempel dari kecamatan lain.",
                        f"Ganti seluruh penyebutan '{d_canon}' non-batas wilayah menjadi '{profile.get('target_district', target.title())}'.",
                        rule_id="PUP-B06", matched_text=m_hit.group(0)
                    )
                    break

    # Also detect duplicated consecutive district or noun tokens on the SAME line ('Dulupi Dulupi', 'Tilamuta Tilamuta')
    dup_tok = re.compile(r'\b([A-Z][a-z]{3,})[ \t]+\1\b')
    for p_idx, pt in enumerate(auditor.pages_text):
        pno = p_idx + 1
        for m in dup_tok.finditer(pt):
            w = m.group(1)
            if w.lower() in {"tahun", "data", "page", "tabel", "table"}:
                continue
            st_p, sec_p = auditor._get_stage_and_section_for_page(pno)
            auditor._add(
                st_p, sec_p, "mayor", pno, auditor._get_page_book(pno, "-"),
                "Pengulangan Kata Ganda",
                f"Pengulangan Kata Identik Berurutan ('{m.group(0)}')",
                f"Pada PDF Hal {pno} tertulis dua kata identik berurutan '{m.group(0)}'.",
                f"Hapus pengulangan kata dan pastikan bentuk bakunya (mis. '{w} District').",
                rule_id="PUP-R03", matched_text=m.group(0)
            )
            break


def inspect_technical_concepts(auditor):
    """
    Detect known conceptual/definition mismatches in Penjelasan Teknis pages
    observed in Excel corpus ('Luas wilayah' explaining 'lokasi di mana / Region Location',
    or truncated Sex Ratio definition missing 'perbandingan/ratio').
    """
    st = auditor.structure
    first_ch = st.get("first_chapter_page") or 23
    bib_start = min(st.get("bib_pages") or [auditor.total_pages])
    for pno in range(first_ch, min(bib_start, first_ch + 65)):
        pt = auditor.pages_text[pno - 1]
        if "PENJELASAN TEKNIS" not in pt.upper() and "TECHNICAL NOTES" not in pt.upper():
            continue
        st_p, sec_p = auditor._get_stage_and_section_for_page(pno)
        pbk = auditor._get_page_book(pno, "-")

        # 1. 'Luas wilayah adalah lokasi di mana...' / 'Region Location is...'
        if re.search(r'Luas\s+wilayah\s+adalah\s+lokasi|Region\s+Location\s+is\s+the\s+location', pt, re.IGNORECASE):
            auditor._add(
                st_p, sec_p, "mayor", pno, pbk,
                "Konsep & Definisi (Penjelasan Teknis)",
                "Definisi 'Luas Wilayah' Tertukar dengan Lokasi Wilayah",
                f"Pada Penjelasan Teknis (PDF Hal {pno}), butir definisi 'Luas wilayah' justru menjelaskan letak/lokasi geografis ('lokasi di mana...' / 'Region Location') bukan definisi ukuran luas wilayah.",
                "Perbaiki definisi dan istilah bahasa Inggris 'Luas wilayah' agar sesuai dengan konsep ukuran luas geografis (atau ubah judul menjadi Letak Wilayah jika yang dimaksud adalah lokasi).",
                rule_id="PUP-B01", matched_text="Luas wilayah"
            )

        # 2. Incomplete Sex Ratio definition ('Rasio jenis kelamin adalah antara...' / 'ration between')
        if re.search(r'Rasio\s+jenis\s+kelamin\s+adalah\s+antara\b', pt, re.IGNORECASE):
            auditor._add(
                st_p, sec_p, "minor", pno, pbk,
                "Konsep & Definisi (Penjelasan Teknis)",
                "Definisi 'Rasio Jenis Kelamin' Kurang Kata 'perbandingan'",
                f"Pada Penjelasan Teknis (PDF Hal {pno}) tertulis 'Rasio jenis kelamin adalah antara penduduk laki-laki...'. Kata 'perbandingan' hilang dari kalimat definisi.",
                "Lengkapi definisi menjadi 'Rasio jenis kelamin adalah perbandingan antara jumlah penduduk laki-laki dan jumlah penduduk perempuan...'.",
                rule_id="PUP-B04", matched_text="Rasio jenis kelamin"
            )
        if re.search(r'\bis\s+the\s+ration\s+between\b', pt, re.IGNORECASE):
            auditor._add(
                st_p, sec_p, "minor", pno, pbk,
                "Konsep & Definisi (Penjelasan Teknis)",
                "Salah Ketik Bahasa Inggris 'ration' (Seharusnya 'ratio')",
                f"Pada terjemahan Penjelasan Teknis (PDF Hal {pno}) tertulis 'is the ration between...'. Bentuk baku yang benar adalah 'ratio'.",
                "Koreksi 'ration' menjadi 'ratio'.",
                rule_id="PUP-R03", matched_text="ration between"
            )


def inspect_full_toc_and_list_sync(auditor):
    """
    Verify EVERY chapter page number in Daftar Isi against actual chapters,
    and check Daftar Tabel / Daftar Gambar numbering sequence, completeness, and page refs.
    """
    st = auditor.structure
    di_pages = st.get("daftar_isi_pages", [])
    di_pno = di_pages[0] if di_pages else 11
    di_book = auditor._get_page_book(di_pno, "ix")

    # 1. Compare every TOC chapter entry's listed page vs actual chapter start page
    chapters = st.get("chapters", [])
    for ch in chapters:
        toc_pg = ch.get("toc_page")
        if toc_pg is None:
            continue
        actual_book = auditor._get_page_book(ch["start"], "-")
        if actual_book != "-" and actual_book.isdigit():
            actual_val = int(actual_book)
            if abs(toc_pg - actual_val) >= 1:
                auditor._add(
                    5, auditor._section_lists(), "kritis", di_pno, di_book,
                    "Sinkronisasi Daftar Isi",
                    f"Nomor Halaman Bab {ch['chapter']} di Daftar Isi Meleset ({toc_pg} vs Aktual {actual_val})",
                    f"Daftar Isi mencantumkan '{ch['label_short']}' pada halaman {toc_pg}, sedangkan halaman aktual pembatas/awal bab di naskah berada pada halaman {actual_val} (PDF Hal {ch['start']}).",
                    f"Perbarui nomor halaman '{ch['label_short']}' pada Daftar Isi menjadi halaman {actual_val} (atau klik Update TOC di InDesign).",
                    rule_id="PUP-D01", matched_text=ch["label_id"][:35]
                )

    # Check Daftar Pustaka page number in TOC vs actual bib_pages[0]
    bib_pages = st.get("bib_pages", [])
    toc_bib_pg = st.get("toc_bib_page")
    if bib_pages and toc_bib_pg is not None:
        bib_book = auditor._get_page_book(bib_pages[0], "-")
        if bib_book.isdigit() and int(bib_book) != toc_bib_pg:
            auditor._add(
                5, auditor._section_lists(), "kritis", di_pno, di_book,
                "Sinkronisasi Daftar Isi",
                f"Nomor Halaman Daftar Pustaka di Daftar Isi Meleset ({toc_bib_pg} vs Aktual {bib_book})",
                f"Daftar Isi mencantumkan Daftar Pustaka pada halaman {toc_bib_pg}, sedangkan halaman aktual Daftar Pustaka berada di halaman {bib_book} (PDF Hal {bib_pages[0]}).",
                f"Koreksi nomor halaman Daftar Pustaka di Daftar Isi menjadi {bib_book}.",
                rule_id="PUP-D01", matched_text="Daftar Pustaka"
            )

    # 2. Check Daftar Tabel numbering sequence (no skipped table numbers e.g. 4.1.1 -> 4.1.3)
    dt_pages = st.get("daftar_tabel_pages", [])
    if dt_pages:
        dt_nums = []
        for pg in dt_pages:
            if not (1 <= pg <= auditor.total_pages):
                continue
            for ln in auditor.pages_text[pg - 1].splitlines():
                m = re.match(r'^\s*(\d+\.\d+(?:\.\d+)?)\s+', ln)
                if m:
                    dt_nums.append((m.group(1), pg))
        # Check ordering inside same (chapter, sub) prefix
        by_prefix = {}
        for tnum, pg in dt_nums:
            parts = [int(x) for x in tnum.split('.')]
            prefix = tuple(parts[:-1])
            by_prefix.setdefault(prefix, []).append((parts[-1], tnum, pg))
        for prefix, items in by_prefix.items():
            for idx in range(1, len(items)):
                prev_last, prev_str, _ = items[idx - 1]
                cur_last, cur_str, cur_pg = items[idx]
                if cur_last != prev_last + 1 and cur_last > prev_last:
                    auditor._add(
                        5, auditor._section_lists(), "mayor", cur_pg, auditor._get_page_book(cur_pg, "-"),
                        "Urutan Nomor Daftar Tabel",
                        f"Penomoran Tabel Tidak Berurut / Melompat ({prev_str} ke {cur_str})",
                        f"Pada Daftar Tabel (PDF Hal {cur_pg}), nomor tabel melompat dari {prev_str} langsung ke {cur_str} (kehilangan nomor sisipan di antaranya).",
                        "Periksa urutan nomor tabel di Daftar Tabel dan batang tubuh agar berurutan tanpa ada yang terlewat.",
                        rule_id="PUP-D02", matched_text=cur_str
                    )

    # 3. Check general text typos from verified corpus lexicon across body pages
    first_ch = st.get("first_chapter_page") or 21
    for pno in range(first_ch, auditor.total_pages):
        pt = auditor.pages_text[pno - 1]
        st_p, sec_p = auditor._get_stage_and_section_for_page(pno)
        pbk = auditor._get_page_book(pno, "-")
        for pat, wrong_lbl, fix_lbl, reason in CORPUS_TYPO_LEXICON:
            m = re.search(pat, pt)
            if m:
                actual_wrong = re.sub(r'\s+', ' ', m.group(0)).strip()
                actual_fix = re.sub(r'\s+', '', actual_wrong) + " (rapat)" if fix_lbl == "__DYNAMIC_YEAR__" else fix_lbl
                already = any(
                    f.get("page_pdf") == pno and actual_wrong.lower() in f.get("title", "").lower()
                    for f in auditor.findings
                )
                if not already:
                    auditor._add(
                        st_p, sec_p, "minor", pno, pbk,
                        "Kesalahan Ketik (Typo) & Istilah",
                        f"Salah Ketik / Ejaan Nonbaku '{actual_wrong}'",
                        f"Pada PDF Hal {pno} (Hlm {pbk}) ditemukan penulisan '{actual_wrong}' ({reason}). Bentuk baku adalah '{actual_fix}'.",
                        f"Koreksi menjadi '{actual_fix}'.",
                        rule_id="PUP-R03", matched_text=actual_wrong
                    )


def consolidate_minor_findings(findings):
    """
    Group repetitive 'minor' findings sharing an identical normalized rule pattern across >= 2 pages
    into a single rich summary finding carrying `occurrences` and `occurrence_count`,
    while keeping Kritis, Mayor, and unique single-page findings untouched.
    """
    consolidated = []
    minor_buckets = {}  # key -> list of finding dicts

    def _bucket_key(f):
        sev = (f.get("severity") or "minor").lower()
        if sev != "minor":
            return None
        title = f.get("title", "")
        rc = f.get("rule_code") or f.get("rule_id") or ""
        if "Spasi Nonstandar Sebelum Tanda Titik Dua" in title:
            m = re.search(r"'([^']+)'", title)
            return ("COLON_SPACE", m.group(1).strip().lower() if m else rc)
        if "Spasi Nonstandar Sebelum Tanda Baca" in title:
            m = re.search(r"Tanda Baca '([^']+)'", title)
            return ("PUNCT_SPACE", m.group(1) if m else rc)
        if "Format Rentang 2 Tahun Menggunakan Tanda Pisah" in title:
            return ("TWO_YEAR_RANGE", "all")
        if "Rata Kanan" in title or "Belum Berada di Tengah Kolom" in title:
            return ("TABLE_ALIGN", rc)
        if "Garis Pembatas Vertikal" in title:
            return ("TABLE_VERT_LINES", rc)
        if "Desimal/Ribuan pada Teks Bahasa Inggris" in title:
            return ("EN_NUM_SEP", rc)
        if "Desimal/Ribuan Bahasa Indonesia" in title:
            return ("ID_NUM_SEP", rc)
        if "Satuan Energi Listrik 'KWh'" in title or "KWh" in title:
            return ("KWH_SI", rc)
        if "Penulisan Kata Depan Ditulis Serangkai" in title:
            m = re.search(r"'([^']+)'", title)
            return ("PREP_JOINED", m.group(1).lower() if m else rc)
        if "Penulisan Kata Ulang Tanpa Tanda Hubung" in title:
            m = re.search(r"'([^']+)'", title)
            return ("REDUPL_NO_HYPHEN", m.group(1).lower() if m else rc)
        if "Salah Ketik / Ejaan Nonbaku" in title:
            m = re.search(r"'([^']+)'", title)
            return ("LEX_TYPO", m.group(1).lower() if m else rc)
        if "Pengulangan Kata Identik" in title:
            return ("DUP_WORD", title)
        return None

    order_slots = []
    for f in findings:
        key = _bucket_key(f)
        if key is None:
            order_slots.append(("single", f))
        else:
            if key not in minor_buckets:
                minor_buckets[key] = []
                order_slots.append(("bucket", key))
            minor_buckets[key].append(f)

    for kind, val in order_slots:
        if kind == "single":
            consolidated.append(val)
            continue
        group = minor_buckets[val]
        if len(group) == 1:
            consolidated.append(group[0])
            continue

        # Merge multi-occurrence repetitive minor findings into 1 rich card
        first = dict(group[0])
        seen_pg = set()
        occ_list = []
        for item in group:
            pno = item.get("page_pdf")
            if pno not in seen_pg:
                seen_pg.add(pno)
                occ_list.append({
                    "page_pdf": pno,
                    "page_book": item.get("page_book", "-"),
                    "bbox": item.get("bbox"),
                    "matched_text": item.get("matched_text") or first.get("title"),
                    "description": item.get("description", ""),
                })
        pgs_sorted = sorted(p for p in seen_pg if isinstance(p, int))
        pg_preview = ", ".join(map(str, pgs_sorted[:8])) + (f", ... (+{len(pgs_sorted) - 8} hlm)" if len(pgs_sorted) > 8 else "")
        base_title = re.sub(r'\s*\([^)]*\)\s*$', '', first.get("title", "")).strip()
        if len(pgs_sorted) >= 2 and "(" in first.get("title", "") and "Tanda Titik Dua" not in first.get("title", ""):
            first["title"] = f"{first['title']} — {len(group)} Kemunculan"
        else:
            first["title"] = f"{first['title']} ({len(group)} Kemunculan)"
        first["occurrence_count"] = len(group)
        first["pages_list"] = pgs_sorted
        first["occurrences"] = occ_list[:40]
        first["description"] = (
            f"Ditemukan pola berulang sebanyak {len(group)} kali pada PDF Hal {pg_preview}. "
            f"Contoh pertama (Hal {first.get('page_pdf')}): {first.get('description', '')}"
        )
        consolidated.append(first)

    return consolidated
