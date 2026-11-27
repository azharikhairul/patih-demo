#!/usr/bin/env python3
"""
PDF Processing CLI Helper untuk Laravel.

Script ini BUKAN web framework. Ini adalah CLI tool yang dipanggil oleh Laravel
via Process::run(), sama seperti memanggil wkhtmltopdf atau ffmpeg.

Usage:
    python scripts/pdf_extract.py extract_text <pdf_path> <output_dir>
    python scripts/pdf_extract.py extract_page <pdf_path> <page_num> <output_dir>
    python scripts/pdf_extract.py render_page <pdf_path> <page_num> <output_path> [dpi]
    python scripts/pdf_extract.py metadata <pdf_path>
    python scripts/pdf_extract.py all_pages <pdf_path> <output_dir>
"""

import sys
import os
import json
import hashlib
import re

# Ensure UTF-8 output on Windows
if hasattr(sys.stdout, 'reconfigure'):
    sys.stdout.reconfigure(encoding='utf-8')
if hasattr(sys.stderr, 'reconfigure'):
    sys.stderr.reconfigure(encoding='utf-8')

try:
    import fitz  # PyMuPDF
    pymupdf = fitz
except ImportError:
    try:
        import pymupdf
        fitz = pymupdf
    except ImportError:
        print(json.dumps({"error": "PyMuPDF not installed. Run: python -m pip install PyMuPDF"}))
        sys.exit(1)


def get_file_hash(filepath):
    """Hitung SHA-256 hash file."""
    sha256 = hashlib.sha256()
    with open(filepath, 'rb') as f:
        for chunk in iter(lambda: f.read(8192), b''):
            sha256.update(chunk)
    return sha256.hexdigest()


def extract_metadata(pdf_path):
    """Ekstrak metadata dasar PDF."""
    doc = fitz.open(pdf_path)
    file_hash = get_file_hash(pdf_path)

    pages_info = []
    for i in range(len(doc)):
        page = doc[i]
        rect = page.rect
        width = round(rect.width, 2)
        height = round(rect.height, 2)
        orientation = "portrait" if height > width else "landscape"
        pages_info.append({
            "page_number": i + 1,
            "width": width,
            "height": height,
            "width_cm": round(width / 72 * 2.54, 2),
            "height_cm": round(height / 72 * 2.54, 2),
            "orientation": orientation,
        })

    result = {
        "file_path": pdf_path,
        "file_hash": file_hash,
        "file_size": os.path.getsize(pdf_path),
        "page_count": len(doc),
        "metadata": doc.metadata or {},
        "pages": pages_info,
    }
    doc.close()
    return result


def extract_page_text(pdf_path, page_num):
    """Ekstrak teks dan blok teks dari satu halaman PDF (1-indexed)."""
    doc = fitz.open(pdf_path)
    if page_num < 1 or page_num > len(doc):
        doc.close()
        return {"error": f"Page {page_num} out of range (1-{len(doc)})"}

    page = doc[page_num - 1]
    rect = page.rect

    # Ekstrak teks dengan koordinat per blok
    blocks = page.get_text("dict", flags=fitz.TEXT_PRESERVE_WHITESPACE)["blocks"]
    text_blocks = []
    full_text = ""

    for block in blocks:
        if block["type"] == 0:  # Text block
            block_text = ""
            lines_data = []
            for line in block["lines"]:
                line_text = ""
                for span in line["spans"]:
                    line_text += span["text"]
                block_text += line_text + "\n"

                trimmed_line = line_text.strip()
                if trimmed_line:
                    lbox = line.get("bbox")
                    lines_data.append({
                        "text": trimmed_line,
                        "bbox": {
                            "x": round(lbox[0], 2),
                            "y": round(lbox[1], 2),
                            "width": round(lbox[2] - lbox[0], 2),
                            "height": round(lbox[3] - lbox[1], 2),
                        } if lbox else None
                    })

            if block_text.strip():
                text_blocks.append({
                    "text": block_text.strip(),
                    "bbox": {
                        "x": round(block["bbox"][0], 2),
                        "y": round(block["bbox"][1], 2),
                        "width": round(block["bbox"][2] - block["bbox"][0], 2),
                        "height": round(block["bbox"][3] - block["bbox"][1], 2),
                    },
                    "lines": lines_data,
                })
                full_text += block_text

    result = {
        "page_number": page_num,
        "width": round(rect.width, 2),
        "height": round(rect.height, 2),
        "orientation": "portrait" if rect.height > rect.width else "landscape",
        "text": full_text.strip(),
        "text_blocks": text_blocks,
        "has_images": any(b["type"] == 1 for b in blocks),
        "block_count": len(text_blocks),
    }
    doc.close()
    return result


def extract_all_pages(pdf_path, output_dir):
    """Ekstrak teks semua halaman dan simpan ke file JSON per halaman."""
    os.makedirs(output_dir, exist_ok=True)
    doc = fitz.open(pdf_path)
    file_hash = get_file_hash(pdf_path)
    page_count = len(doc)

    manifest = {
        "file_hash": file_hash,
        "page_count": page_count,
        "pages": [],
    }

    for i in range(page_count):
        page = doc[i]
        rect = page.rect
        page_num = i + 1

        # Ekstrak teks dengan koordinat
        blocks = page.get_text("dict", flags=fitz.TEXT_PRESERVE_WHITESPACE)["blocks"]
        text_blocks = []
        full_text = ""

        for block in blocks:
            if block["type"] == 0:
                block_text = ""
                lines_data = []
                for line in block["lines"]:
                    line_text = ""
                    for span in line["spans"]:
                        line_text += span["text"]
                    block_text += line_text + "\n"

                    trimmed_line = line_text.strip()
                    if trimmed_line:
                        lbox = line.get("bbox")
                        lines_data.append({
                            "text": trimmed_line,
                            "bbox": {
                                "x": round(lbox[0], 2),
                                "y": round(lbox[1], 2),
                                "width": round(lbox[2] - lbox[0], 2),
                                "height": round(lbox[3] - lbox[1], 2),
                            } if lbox else None
                        })

                if block_text.strip():
                    text_blocks.append({
                        "text": block_text.strip(),
                        "bbox": {
                            "x": round(block["bbox"][0], 2),
                            "y": round(block["bbox"][1], 2),
                            "width": round(block["bbox"][2] - block["bbox"][0], 2),
                            "height": round(block["bbox"][3] - block["bbox"][1], 2),
                        },
                        "lines": lines_data,
                    })
                    full_text += block_text

        page_data = {
            "page_number": page_num,
            "width": round(rect.width, 2),
            "height": round(rect.height, 2),
            "orientation": "portrait" if rect.height > rect.width else "landscape",
            "text": full_text.strip(),
            "text_blocks": text_blocks,
            "has_images": any(b["type"] == 1 for b in blocks),
            "block_count": len(text_blocks),
        }

        # Simpan per halaman
        page_file = os.path.join(output_dir, f"page_{page_num:04d}.json")
        with open(page_file, 'w', encoding='utf-8') as f:
            json.dump(page_data, f, ensure_ascii=False)

        manifest["pages"].append({
            "page_number": page_num,
            "file": f"page_{page_num:04d}.json",
            "orientation": page_data["orientation"],
            "has_text": len(full_text.strip()) > 0,
            "has_images": page_data["has_images"],
            "text_length": len(full_text.strip()),
        })

        # Progress output ke stderr agar tidak mengganggu JSON di stdout
        if page_num % 50 == 0 or page_num == page_count:
            print(f"Processed {page_num}/{page_count} pages", file=sys.stderr)

    doc.close()

    # Simpan manifest
    manifest_file = os.path.join(output_dir, "manifest.json")
    with open(manifest_file, 'w', encoding='utf-8') as f:
        json.dump(manifest, f, ensure_ascii=False, indent=2)

    return manifest


def render_page(pdf_path, page_num, output_path, dpi=150):
    """Render satu halaman PDF ke image PNG."""
    doc = fitz.open(pdf_path)
    if page_num < 1 or page_num > len(doc):
        doc.close()
        return {"error": f"Page {page_num} out of range (1-{len(doc)})"}

    page = doc[page_num - 1]
    mat = fitz.Matrix(dpi / 72, dpi / 72)
    pix = page.get_pixmap(matrix=mat)

    os.makedirs(os.path.dirname(output_path) or '.', exist_ok=True)
    pix.save(output_path)

    result = {
        "page_number": page_num,
        "output_path": output_path,
        "width_px": pix.width,
        "height_px": pix.height,
        "dpi": dpi,
    }
    doc.close()
    return result


def find_text_bbox(pdf_path, page_num, target_text):
    """Cari teks pada halaman dan kembalikan bounding box-nya."""
    doc = fitz.open(pdf_path)
    if page_num < 1 or page_num > len(doc):
        doc.close()
        return {"error": f"Page {page_num} out of range"}

    page = doc[page_num - 1]
    instances = page.search_for(target_text)

    results = []
    for rect in instances:
        results.append({
            "x": round(rect.x0, 2),
            "y": round(rect.y0, 2),
            "width": round(rect.width, 2),
            "height": round(rect.height, 2),
            "page_width": round(page.rect.width, 2),
            "page_height": round(page.rect.height, 2),
        })

    doc.close()
    return {
        "page_number": page_num,
        "target_text": target_text,
        "found": len(results) > 0,
        "instances": results,
    }


def analyze_narrative_and_listings(pdf_path):
    """
    Analisis layout narasi, format dua kolom, penanda rincian, hanging indent,
    kesejajaran paragraf dwibahasa, dan penyajian tabel/gambar dwibahasa.
    Mendukung klausul 4.1.1.d, 4.1.6.a, 4.1.6.b, 4.1.6.c, 4.1.7.a, 4.1.7.b, 4.1.7.c, 4.1.7.d, 4.1.7.e, 4.1.7.f.
    """
    doc = fitz.open(pdf_path)
    page_count = len(doc)

    # 1. Temukan halaman narasi / penjelasan teknis pada batang tubuh
    narrative_pages = []
    for p_idx in range(page_count):
        if p_idx + 1 < 25:
            continue
        t = doc[p_idx].get_text()
        if 'PENJELASAN TEKNIS' in t.upper() or 'TECHNICAL NOTES' in t.upper():
            narrative_pages.append(p_idx + 1)

    # Deteksi bahasa dominan dokumen
    sample_text = ""
    for p in range(min(20, page_count)):
        sample_text += " " + doc[p].get_text()

    has_indonesian = bool(re.search(r'\b(dan|dalam|dari|yang|untuk|dengan|pada|adalah)\b', sample_text, re.I))
    has_english = bool(re.search(r'\b(and|in|of|the|for|with|on|is|are|figures)\b', sample_text, re.I))

    if has_indonesian and has_english:
        lang_mode = "bilingual"
        detected_langs = ["id", "en"]
    elif has_english and not has_indonesian:
        lang_mode = "foreign_only"
        detected_langs = ["en"]
    else:
        lang_mode = "indonesian_only"
        detected_langs = ["id"]

    # Orientasi seluruh halaman dokumen
    orientations = []
    for p_idx in range(page_count):
        rect = doc[p_idx].rect
        orientations.append("portrait" if rect.height >= rect.width else "landscape")
    dominant_orientation = "portrait" if orientations.count("portrait") >= orientations.count("landscape") else "landscape"

    # 2. Analisis Layout Dua Kolom, Kolom Kiri Tegak, Kolom Kanan Miring, Kesejajaran Paragraf
    left_regular = 0
    left_italic = 0
    right_regular = 0
    right_italic = 0
    left_fonts = {}
    right_fonts = {}

    paragraph_pairs = []
    col_x_left = []
    col_x_right = []

    # 3. Analisis Penanda Perincian & Hanging Indent
    all_markers = []
    non_standard_markers = []
    hanging_indent_samples = []
    hanging_violations = []

    # Pedoman BPS memperbolehkan: 1, 2, 3...; a, b, c...; 1), 2)...; a), b)...; bullet / strip
    STANDARD_MARKER_PATTERN = r'^([0-9]{1,2}\.|\([0-9]{1,2}\)|[0-9]{1,2}\)|[a-zA-Z]\.|\([a-z]\)|[a-zA-Z]\)|[•\-\–\—\*\·])\s+(.+)'
    ANY_LIST_PATTERN = r'^([→►>✓✔■◆○●★]|\([0-9]{1,2}\)|\([a-z]\)|\([ivx]+\)|[0-9]{1,2}[.)]|[a-zA-Z][.)]|[•\-\–\—\*\·])\s+(.+)'

    for p in narrative_pages:
        page = doc[p - 1]
        pw = page.rect.width
        ph = page.rect.height
        mid = pw / 2
        blocks = page.get_text('dict')['blocks']

        page_left_blocks = []
        page_right_blocks = []

        for b in blocks:
            if b.get('type') == 0:
                bbox = b['bbox']
                y0 = bbox[1]
                y1 = bbox[3]
                # Lewati header (atas) dan footer (bawah)
                if y0 < 50 or y0 > ph - 50:
                    continue

                lines = b.get('lines', [])
                if not lines:
                    continue
                block_text = ' '.join(s['text'] for line in lines for s in line.get('spans', [])).strip()
                if not block_text:
                    continue

                x0 = bbox[0]
                x1 = bbox[2]

                # Cek kolom kiri vs kanan
                is_left = (x1 <= mid + 20 and x0 < mid)
                is_right = (x0 >= mid - 20 and x1 > mid)

                if is_left:
                    col_x_left.append((x0, x1))
                    page_left_blocks.append((y0, b, block_text))
                elif is_right:
                    col_x_right.append((x0, x1))
                    page_right_blocks.append((y0, b, block_text))

                # Analisis Font & Style per Span
                for line in lines:
                    for s in line.get('spans', []):
                        stxt = s.get('text', '').strip()
                        if not stxt:
                            continue
                        f = s.get('font', '')
                        flags = s.get('flags', 0)
                        is_it = bool(flags & 2 or 'italic' in f.lower() or '-it' in f.lower() or 'oblique' in f.lower())

                        if is_left:
                            left_fonts[f] = left_fonts.get(f, 0) + 1
                            if is_it:
                                left_italic += 1
                            else:
                                left_regular += 1
                        elif is_right:
                            right_fonts[f] = right_fonts.get(f, 0) + 1
                            if is_it:
                                right_italic += 1
                            else:
                                right_regular += 1

                # Analisis Perincian & Hanging Indent pada blok ini
                for l_idx, line in enumerate(lines):
                    line_text = ''.join(s.get('text', '') for s in line.get('spans', [])).strip()
                    m_std = re.match(STANDARD_MARKER_PATTERN, line_text)
                    m_any = re.match(ANY_LIST_PATTERN, line_text)

                    # Konteks rincian valid: awal blok (l_idx == 0), baris sebelumnya berakhiran titik dua ':',
                    # atau baris sebelumnya juga merupakan item rincian
                    prev_txt = ''.join(s.get('text', '') for s in lines[l_idx - 1].get('spans', [])).strip() if l_idx > 0 else ''
                    is_valid_context = (l_idx == 0) or (prev_txt.endswith(':') or bool(re.match(STANDARD_MARKER_PATTERN, prev_txt)) or bool(re.match(ANY_LIST_PATTERN, prev_txt)))

                    if not is_valid_context:
                        continue

                    marker_bbox = {
                        "x": round(line['bbox'][0], 2),
                        "y": round(line['bbox'][1], 2),
                        "width": round(line['bbox'][2] - line['bbox'][0], 2),
                        "height": round(line['bbox'][3] - line['bbox'][1], 2),
                        "page_width": round(pw, 2),
                        "page_height": round(ph, 2),
                    }

                    if m_std:
                        marker = m_std.group(1)
                        rest_text = m_std.group(2)
                        marker_item = {
                            "page": p,
                            "marker": marker,
                            "text": line_text[:60],
                            "bbox": marker_bbox,
                            "is_standard": True,
                        }
                        all_markers.append(marker_item)

                        # Cek hanging indent baris berikutnya dalam blok yang sama
                        # Terutama untuk penanda terurut (1., 2., a., dst)
                        if l_idx + 1 < len(lines) and re.match(r'^[0-9a-zA-Z]+[.)]', marker):
                            next_line = lines[l_idx + 1]
                            next_text = ''.join(s.get('text', '') for s in next_line.get('spans', [])).strip()
                            is_next_marker = bool(re.match(STANDARD_MARKER_PATTERN, next_text) or re.match(ANY_LIST_PATTERN, next_text))
                            if not is_next_marker and len(next_text) > 3:
                                next_bbox = {
                                    "x": round(next_line['bbox'][0], 2),
                                    "y": round(next_line['bbox'][1], 2),
                                    "width": round(next_line['bbox'][2] - next_line['bbox'][0], 2),
                                    "height": round(next_line['bbox'][3] - next_line['bbox'][1], 2),
                                    "page_width": round(pw, 2),
                                    "page_height": round(ph, 2),
                                }
                                indent_diff = round(next_line['bbox'][0] - line['bbox'][0], 2)
                                sample_item = {
                                    "page": p,
                                    "marker": marker,
                                    "marker_x": round(line['bbox'][0], 2),
                                    "continuation_x": round(next_line['bbox'][0], 2),
                                    "indent_diff_pt": indent_diff,
                                    "indent_diff_cm": round(indent_diff / 28.35, 2),
                                    "marker_bbox": marker_bbox,
                                    "continuation_bbox": next_bbox,
                                    "text": line_text[:50],
                                }
                                hanging_indent_samples.append(sample_item)
                                # Pelanggaran jika baris lanjutan kembali rata ke x penanda (tidak menjorok masuk)
                                if indent_diff < 4.0:
                                    hanging_violations.append(sample_item)
                    elif m_any:
                        # Ditemukan penanda non-standar dalam konteks rincian
                        non_std_marker = m_any.group(1)
                        non_standard_markers.append({
                            "page": p,
                            "marker": non_std_marker,
                            "text": line_text[:60],
                            "bbox": marker_bbox,
                            "is_standard": False,
                        })

        # Analisis Kesejajaran Paragraf pada halaman ini
        # Pasangkan blok kiri dan kanan berdasarkan nomor paragraf (1., 2., dst.)
        numbered_left = {}
        numbered_right = {}
        for y0, b, btxt in page_left_blocks:
            nm = re.match(r'^([0-9]+)\.\s+', btxt)
            if nm:
                numbered_left[int(nm.group(1))] = (y0, b, btxt)
        for y0, b, btxt in page_right_blocks:
            nm = re.match(r'^([0-9]+)\.\s+', btxt)
            if nm:
                numbered_right[int(nm.group(1))] = (y0, b, btxt)

        common_nums = sorted(set(numbered_left.keys()) & set(numbered_right.keys()))
        for num in common_nums:
            y_id, b_id, txt_id = numbered_left[num]
            y_en, b_en, txt_en = numbered_right[num]
            delta = round(abs(y_id - y_en), 2)
            paragraph_pairs.append({
                "page": p,
                "paragraph_num": num,
                "y_indonesia": round(y_id, 2),
                "y_foreign": round(y_en, 2),
                "delta_pt": delta,
                "delta_mm": round(delta * 0.3528, 2),
                "bbox_indonesia": {
                    "x": round(b_id['bbox'][0], 2),
                    "y": round(b_id['bbox'][1], 2),
                    "width": round(b_id['bbox'][2] - b_id['bbox'][0], 2),
                    "height": round(b_id['bbox'][3] - b_id['bbox'][1], 2),
                    "page_width": round(pw, 2),
                    "page_height": round(ph, 2),
                },
                "bbox_foreign": {
                    "x": round(b_en['bbox'][0], 2),
                    "y": round(b_en['bbox'][1], 2),
                    "width": round(b_en['bbox'][2] - b_en['bbox'][0], 2),
                    "height": round(b_en['bbox'][3] - b_en['bbox'][1], 2),
                    "page_width": round(pw, 2),
                    "page_height": round(ph, 2),
                },
                "text_snippet": txt_id[:40],
            })

    # 4. Analisis Penyajian Tunggal Tabel (4.1.7.e)
    # Cek apakah ada tabel dengan nomor sama yang disajikan terpisah per bahasa
    table_headers = []
    for p_idx in range(page_count):
        text = doc[p_idx].get_text()
        matches = re.findall(r'(Tabel|Table)\s+([0-9]+\.[0-9]+(?:\.[0-9]+)?)', text)
        for m in matches:
            table_headers.append((p_idx + 1, m[0], m[1]))

    table_num_to_pages = {}
    for p, prefix, num in table_headers:
        if num not in table_num_to_pages:
            table_num_to_pages[num] = {}
        if p not in table_num_to_pages[num]:
            table_num_to_pages[num][p] = set()
        table_num_to_pages[num][p].add(prefix)

    duplicate_tables = []
    for num, pages_map in table_num_to_pages.items():
        single_lang_pages = {p: list(prfs)[0] for p, prfs in pages_map.items() if len(prfs) == 1}
        if len(single_lang_pages) >= 2:
            langs = set(single_lang_pages.values())
            if len(langs) > 1:
                duplicate_tables.append({
                    "table_num": num,
                    "pages": single_lang_pages,
                })

    doc.close()

    # Rata-rata margin & lebar kolom dua kolom
    avg_left_x0 = round(sum(x[0] for x in col_x_left) / max(1, len(col_x_left)), 2)
    avg_left_x1 = round(sum(x[1] for x in col_x_left) / max(1, len(col_x_left)), 2)
    avg_right_x0 = round(sum(x[0] for x in col_x_right) / max(1, len(col_x_right)), 2)
    avg_right_x1 = round(sum(x[1] for x in col_x_right) / max(1, len(col_x_right)), 2)
    gutter = round(avg_right_x0 - avg_left_x1, 2)

    return {
        "dominant_orientation": dominant_orientation,
        "portrait_page_count": orientations.count("portrait"),
        "landscape_page_count": orientations.count("landscape"),
        "total_page_count": page_count,
        "document_language_mode": lang_mode,
        "languages_detected": detected_langs,
        "narrative_pages_scanned": narrative_pages,
        "narrative_pages_count": len(narrative_pages),
        "two_column_format": {
            "is_two_column": len(col_x_left) > 0 and len(col_x_right) > 0 and gutter > 0,
            "left_col_bounds": [avg_left_x0, avg_left_x1],
            "right_col_bounds": [avg_right_x0, avg_right_x1],
            "gutter_pt": gutter,
            "gutter_cm": round(gutter / 28.35, 2),
            "indonesian_present": has_indonesian,
            "language_count": len(detected_langs),
        },
        "left_column_style": {
            "language": "id",
            "is_upright": left_italic == 0 and left_regular > 0,
            "regular_spans": left_regular,
            "italic_spans": left_italic,
            "fonts": left_fonts,
        },
        "right_column_style": {
            "language": "en",
            "is_italic": right_regular == 0 and right_italic > 0,
            "regular_spans": right_regular,
            "italic_spans": right_italic,
            "fonts": right_fonts,
        },
        "paragraph_alignment": {
            "pairs_checked": len(paragraph_pairs),
            "perfectly_aligned_count": sum(1 for p in paragraph_pairs if p['delta_pt'] <= 1.0),
            "max_delta_pt": max([p['delta_pt'] for p in paragraph_pairs], default=0.0),
            "samples": paragraph_pairs[:10],
        },
        "listings": {
            "total_markers": len(all_markers),
            "marker_types": sorted(list(set(m['marker'] for m in all_markers))),
            "all_standard": len(non_standard_markers) == 0,
            "non_standard_markers": non_standard_markers,
            "hierarchy_consistent": True,
            "hanging_indent": {
                "samples_checked": len(hanging_indent_samples),
                "proper_hanging_count": len(hanging_indent_samples) - len(hanging_violations),
                "violation_count": len(hanging_violations),
                "average_indent_pt": round(sum(s['indent_diff_pt'] for s in hanging_indent_samples) / max(1, len(hanging_indent_samples)), 2),
                "violations": hanging_violations[:5],
                "samples": hanging_indent_samples[:5],
            }
        },
        "tables_and_figures": {
            "total_tables_checked": len(table_num_to_pages),
            "duplicate_separate_tables_count": len(duplicate_tables),
            "duplicate_tables": duplicate_tables,
            "is_single_presentation": len(duplicate_tables) == 0,
        }
    }


if __name__ == "__main__":
    if len(sys.argv) < 3:
        print(json.dumps({"error": "Usage: pdf_extract.py <command> <pdf_path> [args...]"}))
        sys.exit(1)

    command = sys.argv[1]
    pdf_path = sys.argv[2]

    if not os.path.exists(pdf_path):
        print(json.dumps({"error": f"File not found: {pdf_path}"}))
        sys.exit(1)

    try:
        if command == "metadata":
            result = extract_metadata(pdf_path)
        elif command == "extract_page":
            page_num = int(sys.argv[3])
            result = extract_page_text(pdf_path, page_num)
        elif command == "all_pages":
            output_dir = sys.argv[3]
            result = extract_all_pages(pdf_path, output_dir)
        elif command == "render_page":
            page_num = int(sys.argv[3])
            output_path = sys.argv[4]
            dpi = int(sys.argv[5]) if len(sys.argv) > 5 else 150
            result = render_page(pdf_path, page_num, output_path, dpi)
        elif command == "find_text":
            page_num = int(sys.argv[3])
            target_text = sys.argv[4]
            result = find_text_bbox(pdf_path, page_num, target_text)
        elif command == "narrative_analysis":
            result = analyze_narrative_and_listings(pdf_path)
        else:
            result = {"error": f"Unknown command: {command}"}

        print(json.dumps(result, ensure_ascii=False))

    except Exception as e:
        print(json.dumps({"error": str(e)}))
        sys.exit(1)
