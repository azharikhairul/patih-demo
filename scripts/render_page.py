import sys
import os
import fitz

if len(sys.argv) < 3:
    sys.exit(1)

pdf_path = sys.argv[1]
page_num = int(sys.argv[2])
dpi = int(sys.argv[3]) if len(sys.argv) > 3 else 150

if not os.path.exists(pdf_path):
    sys.exit(1)

try:
    doc = fitz.open(pdf_path)
    if page_num < 1 or page_num > len(doc):
        sys.exit(1)
    page = doc.load_page(page_num - 1)
    pix = page.get_pixmap(dpi=dpi)
    sys.stdout.buffer.write(pix.tobytes("png"))
except Exception as e:
    sys.exit(1)
