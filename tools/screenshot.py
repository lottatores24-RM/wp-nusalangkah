"""Screenshot full-page halaman demo dengan Microsoft Edge headless.

Pemakaian:  python tools/screenshot.py [nama ...]
Hasil:      docs/screenshots/<nama>-<desktop|mobile>.png
"""

from __future__ import annotations

import subprocess
import sys
from pathlib import Path

from PIL import Image

EDGE = r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
BASE = "http://localhost:8080"
OUT = Path(__file__).resolve().parent.parent / "docs" / "screenshots"
PAGES = {
    "beranda": "/",
    "paket": "/paket/",
    "paket-filter": "/paket/?destinasi=jawa-timur&urut=termurah",
    "detail-paket": "/paket/bromo-ijen-3h2m/",
    "kontak": "/kontak/",
    "jurnal": "/jurnal/",
    "artikel": "/tips-sunrise-borobudur/",
    "404": "/halaman-tidak-ada/",
}
SIZES = {"desktop": (1440, 7000), "mobile": (390, 12000)}


def crop_bottom(path: Path) -> None:
    """Membuang area putih kosong di bawah footer (abaikan tombol WA melayang di kanan)."""
    img = Image.open(path).convert("RGB")
    w, h = img.size
    px = img.load()
    for y in range(h - 1, 0, -1):
        if any(sum(px[x, y]) < 740 for x in range(0, int(w * .7), 7)):
            img.crop((0, 0, w, y + 1)).save(path, optimize=True)
            return


def shoot(name: str, path: str, size: str) -> Path:
    OUT.mkdir(parents=True, exist_ok=True)
    w, h = SIZES[size]
    out = OUT / f"{name}-{size}.png"
    url = BASE + path
    if size == "mobile":
        # Edge headless punya lebar jendela minimum, jadi tampilan ponsel
        # dirender di dalam iframe selebar 390 px lalu dipotong.
        wrap = OUT / "_mobile.html"
        wrap.write_text(
            f'<!doctype html><body style="margin:0;background:#fff">'
            f'<iframe src="{url}" style="border:0;width:{w}px;height:{h}px;display:block"></iframe></body>',
            encoding="utf-8",
        )
        url = wrap.as_uri()
    subprocess.run(
        [EDGE, "--headless=new", "--disable-gpu", "--hide-scrollbars", f"--window-size={max(w, 600)},{h}",
         "--virtual-time-budget=20000", f"--screenshot={out}", url],
        check=True, capture_output=True, timeout=120,
    )
    if size == "mobile":
        Image.open(out).crop((0, 0, w, h)).save(out)
        (OUT / "_mobile.html").unlink()
    crop_bottom(out)
    return out


if __name__ == "__main__":
    names = sys.argv[1:] or list(PAGES)
    for n in names:
        for s in SIZES:
            print(shoot(n, PAGES[n], s))
