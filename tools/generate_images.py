"""Generator ilustrasi destinasi (SVG -> JPG) untuk konten demo tema Nusa Langkah.

Semua gambar dibuat dari kode (tanpa foto milik orang lain), jadi aman dipakai
di portofolio. Render SVG ke PNG memakai Microsoft Edge headless, lalu
dikonversi ke JPG (kualitas 82) dengan Pillow.

Pemakaian:  python tools/generate_images.py
Hasil:      tools/images/*.jpg
"""

from __future__ import annotations

import math
import random
import subprocess
import sys
from pathlib import Path

from PIL import Image

W, H = 1600, 1000
OUT = Path(__file__).with_name("images")
EDGE = r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"


def ridge(seed: int, base: float, amp: float, rough: float = 1.0, peaks: list[tuple[float, float, float]] | None = None) -> str:
    """Garis punggung gunung: jumlah gelombang sinus + puncak tambahan."""
    rnd = random.Random(seed)
    waves = [(rnd.uniform(0.6, 2.4) * rough, rnd.uniform(0, 6.28), rnd.uniform(0.3, 1.0)) for _ in range(5)]
    pts = []
    for i in range(0, 101):
        x = i / 100
        y = sum(a * math.sin(f * x * 6.28 + p) for f, p, a in waves) / 3.2
        for px, ph, pw in peaks or []:
            y += ph * math.exp(-((x - px) ** 2) / (2 * pw ** 2))
        pts.append((x * W, base - y * amp))
    return " ".join(f"{x:.1f},{y:.1f}" for x, y in pts) + f" {W},{H} 0,{H}"


def volcano(cx: float, base: float, height: float, width: float, crater: float = 40) -> str:
    """Siluet gunung api dengan kawah datar."""
    l, r = cx - width / 2, cx + width / 2
    top = base - height
    return (
        f"M{l - 300},{base + 40} C{l},{base} {cx - crater * 2.2},{top + 60} {cx - crater},{top} "
        f"L{cx - crater * .3},{top + 10} L{cx + crater * .4},{top + 4} L{cx + crater},{top} "
        f"C{cx + crater * 2.2},{top + 60} {r},{base} {r + 300},{base + 40} L{r + 300},{H} L{l - 300},{H} Z"
    )


def smoke(cx: float, top: float, color: str = "#ffffff", op: float = .35) -> str:
    out = []
    for i in range(7):
        out.append(f'<circle cx="{cx + i * 26 + (i % 2) * 14}" cy="{top - 30 - i * 34}" r="{26 + i * 9}" fill="{color}" opacity="{op - i * .04:.2f}"/>')
    return "".join(out)


def clouds(seed: int, n: int, ymax: float, color: str = "#fff", op: float = .5) -> str:
    rnd = random.Random(seed)
    out = []
    for _ in range(n):
        x, y, s = rnd.uniform(-100, W), rnd.uniform(60, ymax), rnd.uniform(.6, 1.5)
        out.append(
            f'<g opacity="{op * rnd.uniform(.6, 1):.2f}" fill="{color}" transform="translate({x:.0f},{y:.0f}) scale({s:.2f})">'
            '<ellipse cx="0" cy="0" rx="110" ry="22"/><ellipse cx="-30" cy="-14" rx="48" ry="26"/><ellipse cx="30" cy="-20" rx="56" ry="32"/></g>'
        )
    return "".join(out)


def stupa_temple(cx: float, base: float, scale: float, color: str) -> str:
    """Siluet candi berundak dengan stupa (gaya Borobudur)."""
    parts = []
    w = 900 * scale
    for i in range(6):
        tw = w * (1 - i * .13)
        th = 40 * scale
        y = base - (i + 1) * th
        parts.append(f'<rect x="{cx - tw / 2:.1f}" y="{y:.1f}" width="{tw:.1f}" height="{th + 1:.1f}" fill="{color}"/>')
    top = base - 6 * 40 * scale
    for ring, (rw, ry) in enumerate([(w * .36, top), (w * .24, top - 34 * scale)]):
        k = 7 - ring * 2
        for j in range(k):
            x = cx - rw / 2 + j * rw / (k - 1)
            parts.append(f'<path d="M{x - 24 * scale},{ry + 1} C{x - 24 * scale},{ry - 40 * scale} {x + 24 * scale},{ry - 40 * scale} {x + 24 * scale},{ry + 1} Z" fill="{color}"/>'
                         f'<rect x="{x - 3 * scale}" y="{ry - 48 * scale}" width="{6 * scale}" height="{18 * scale}" fill="{color}"/>')
    mt = top - 34 * scale
    parts.append(f'<rect x="{cx - w * .14:.1f}" y="{mt:.1f}" width="{w * .28:.1f}" height="{34 * scale + 1:.1f}" fill="{color}"/>'
                 f'<path d="M{cx - 70 * scale},{mt + 1} C{cx - 70 * scale},{mt - 110 * scale} {cx + 70 * scale},{mt - 110 * scale} {cx + 70 * scale},{mt + 1} Z" fill="{color}"/>'
                 f'<path d="M{cx - 8 * scale},{mt - 80 * scale} L{cx},{mt - 170 * scale} L{cx + 8 * scale},{mt - 80 * scale} Z" fill="{color}"/>')
    return "".join(parts)


def spire_temple(cx: float, base: float, h: float, color: str) -> str:
    """Siluet candi menjulang (gaya Prambanan)."""
    w = h * .42
    d = f"M{cx - w / 2},{base} L{cx - w / 2},{base - h * .28} "
    tiers = 7
    for i in range(tiers):
        y = base - h * .28 - i * h * .09
        ww = w / 2 * (1 - i * .12)
        d += f"L{cx - ww},{y} L{cx - ww * .86},{y - h * .045} L{cx - ww * .9},{y - h * .09} "
    d += f"L{cx},{base - h} "
    for i in reversed(range(tiers)):
        y = base - h * .28 - i * h * .09
        ww = w / 2 * (1 - i * .12)
        d += f"L{cx + ww * .9},{y - h * .09} L{cx + ww * .86},{y - h * .045} L{cx + ww},{y} "
    d += f"L{cx + w / 2},{base - h * .28} L{cx + w / 2},{base} Z"
    return f'<path d="{d}" fill="{color}"/>'


def palm(x: float, base: float, h: float, color: str, lean: float = 0.15) -> str:
    tx, ty = x + h * lean, base - h
    leaves = "".join(
        f'<path d="M{tx},{ty} Q{tx + math.cos(a) * h * .25},{ty + math.sin(a) * h * .12 - h * .12} {tx + math.cos(a) * h * .45},{ty + math.sin(a) * h * .2 + h * .05}" stroke="{color}" stroke-width="{h * .035:.1f}" fill="none" stroke-linecap="round"/>'
        for a in [-3.0, -2.4, -1.9, -1.2, -.6, 0, .4]
    )
    return f'<path d="M{x},{base} Q{x + h * lean * .2},{base - h * .5} {tx},{ty}" stroke="{color}" stroke-width="{h * .03:.1f}" fill="none"/>' + leaves


def trees(seed: int, base: float, color: str, n: int = 40, hmin: float = 40, hmax: float = 110) -> str:
    rnd = random.Random(seed)
    out = []
    for _ in range(n):
        x, h = rnd.uniform(-40, W + 40), rnd.uniform(hmin, hmax)
        out.append(f'<ellipse cx="{x:.0f}" cy="{base - h * .55:.0f}" rx="{h * .38:.0f}" ry="{h * .55:.0f}" fill="{color}"/>')
    return "".join(out) + f'<rect x="0" y="{base - 10}" width="{W}" height="{H - base + 10}" fill="{color}"/>'


def terraces(base: float, colors: list[str]) -> str:
    out = []
    for i in range(9):
        y = base + i * 62
        c = colors[i % len(colors)]
        out.append(f'<path d="M-50,{y} C400,{y - 70 + i * 6} 900,{y + 40} 1700,{y - 30} L1700,{H} L-50,{H} Z" fill="{c}"/>'
                   f'<path d="M-50,{y} C400,{y - 70 + i * 6} 900,{y + 40} 1700,{y - 30}" stroke="#ffffff" stroke-opacity=".18" stroke-width="3" fill="none"/>')
    return "".join(out)


def sea(top: float, c1: str, c2: str, waves: int = 10) -> str:
    out = [f'<rect x="0" y="{top}" width="{W}" height="{H - top}" fill="url(#seaGrad)"/>',
           f'<linearGradient id="seaGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{c1}"/><stop offset="1" stop-color="{c2}"/></linearGradient>']
    rnd = random.Random(int(top))
    for i in range(waves):
        y = top + 20 + i * (H - top) / waves
        x = rnd.uniform(0, W * .6)
        out.append(f'<path d="M{x},{y} q40,-8 80,0 t80,0" stroke="#fff" stroke-opacity="{.25 + i * .03:.2f}" stroke-width="3" fill="none" stroke-linecap="round"/>')
    return "".join(out)


def scene(sky: tuple[str, str, str], sun: tuple[float, float, float, str], body: str, haze: str = "#fff") -> str:
    sx, sy, sr, sc = sun
    return f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}">
<defs>
 <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{sky[0]}"/><stop offset=".55" stop-color="{sky[1]}"/><stop offset="1" stop-color="{sky[2]}"/></linearGradient>
 <radialGradient id="glow"><stop offset="0" stop-color="{sc}" stop-opacity=".9"/><stop offset=".3" stop-color="{sc}" stop-opacity=".35"/><stop offset="1" stop-color="{sc}" stop-opacity="0"/></radialGradient>
 <linearGradient id="haze" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{haze}" stop-opacity="0"/><stop offset="1" stop-color="{haze}" stop-opacity=".35"/></linearGradient>
 <radialGradient id="vig" cx=".5" cy=".45" r=".75"><stop offset=".6" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".35"/></radialGradient>
 <filter id="grain"><feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="2" stitchTiles="stitch"/><feColorMatrix values="0 0 0 0 .5  0 0 0 0 .5  0 0 0 0 .5  0 0 0 .06 0"/></filter>
</defs>
<rect width="{W}" height="{H}" fill="url(#sky)"/>
<circle cx="{sx}" cy="{sy}" r="{sr * 5}" fill="url(#glow)"/>
<circle cx="{sx}" cy="{sy}" r="{sr}" fill="{sc}"/>
{body}
<rect width="{W}" height="{H}" fill="url(#vig)"/>
<rect width="{W}" height="{H}" filter="url(#grain)"/>
</svg>"""


def build() -> dict[str, str]:
    s: dict[str, str] = {}

    # Hero: Merapi & Borobudur saat fajar.
    s["hero-jogja"] = scene(
        ("#21324f", "#c9687a", "#f7b267"), (1050, 520, 70, "#ffe3b0"),
        clouds(3, 7, 380, "#ffd9c0", .35)
        + f'<path d="{volcano(1120, 620, 360, 900)}" fill="#5b4a6b"/>' + smoke(1120, 260, "#ffe7d1", .28)
        + f'<polygon points="{ridge(11, 650, 60)}" fill="#3f3a5c" opacity=".9"/>'
        + '<rect y="560" width="1600" height="200" fill="url(#haze)"/>'
        + stupa_temple(460, 830, .95, "#241f3b")
        + f'<polygon points="{ridge(5, 800, 30)}" fill="#1b1830"/>'
        + trees(8, 860, "#120f22", 34, 60, 150),
        "#ffd7b5",
    )

    s["borobudur"] = scene(
        ("#2b3a67", "#e07a5f", "#f2cc8f"), (800, 560, 60, "#fff1c9"),
        clouds(21, 6, 360, "#ffe3c8", .4)
        + f'<polygon points="{ridge(4, 560, 120, peaks=[(.2, 1.6, .08), (.78, 1.2, .1)])}" fill="#6d5a7a" opacity=".8"/>'
        + '<rect y="480" width="1600" height="220" fill="url(#haze)"/>'
        + f'<polygon points="{ridge(9, 700, 40)}" fill="#4a3f5f"/>'
        + stupa_temple(800, 900, 1.45, "#221c33")
        + trees(12, 930, "#15111f", 30, 70, 170),
        "#ffd7b5",
    )

    s["prambanan"] = scene(
        ("#1e3a5f", "#f28c5a", "#fcd29f"), (1180, 600, 55, "#fff0c4"),
        clouds(31, 5, 330, "#ffe0c2", .45)
        + f'<polygon points="{ridge(14, 700, 50)}" fill="#7a5c6e" opacity=".75"/>'
        + spire_temple(800, 880, 520, "#2a1f33") + spire_temple(520, 880, 340, "#33263f") + spire_temple(1080, 880, 340, "#33263f")
        + spire_temple(330, 880, 230, "#3d2f4a") + spire_temple(1270, 880, 230, "#3d2f4a")
        + f'<rect y="870" width="1600" height="130" fill="#1c1524"/>' + trees(18, 940, "#120d18", 18, 50, 110),
    )

    s["merapi"] = scene(
        ("#4f86c6", "#9cc5e8", "#e8f1f7"), (300, 220, 50, "#fffbe8"),
        clouds(41, 8, 300, "#ffffff", .7)
        + f'<path d="{volcano(900, 700, 480, 1100, 50)}" fill="#5d6b78"/>' + smoke(900, 220, "#ffffff", .6)
        + f'<path d="M900,230 L860,700 L940,700 Z" fill="#4a5662" opacity=".5"/>'
        + f'<polygon points="{ridge(19, 740, 50)}" fill="#3f7d4f"/>'
        + f'<polygon points="{ridge(23, 840, 40)}" fill="#2f6340"/>'
        + trees(27, 920, "#1f4a2e", 40, 60, 140),
        "#ffffff",
    )

    s["gunungkidul"] = scene(
        ("#3f8fcf", "#8fd0f0", "#e9f7fb"), (1250, 200, 55, "#fffbe8"),
        clouds(51, 6, 280, "#ffffff", .8)
        + sea(560, "#2bb0c8", "#0e6f8a")
        + '<path d="M-20,470 C120,430 260,420 330,470 C380,500 420,560 470,640 C430,700 300,760 -20,780 Z" fill="#6d8b4a"/>'
        + '<path d="M-20,540 C150,520 300,540 400,600 C430,650 420,700 300,760 C200,790 80,800 -20,800 Z" fill="#c8a77a"/>'
        + '<path d="M60,600 C150,590 250,610 330,650" stroke="#a88a60" stroke-width="5" fill="none" opacity=".6"/>'
        + '<path d="M1600,520 C1450,480 1380,500 1320,560 C1290,620 1300,640 1600,640 Z" fill="#5f7d42"/>'
        + '<path d="M0,860 C400,800 900,880 1600,820 L1600,1000 L0,1000 Z" fill="#f2dfb5"/>'
        + '<path d="M0,860 C400,800 900,880 1600,820" stroke="#ffffff" stroke-width="8" stroke-opacity=".7" fill="none"/>'
        + palm(140, 900, 380, "#24351c", .22) + palm(1460, 880, 330, "#24351c", -.25),
    )

    s["dieng"] = scene(
        ("#e9a06b", "#f6d29c", "#fdf0d5"), (800, 430, 60, "#fff7dc"),
        f'<polygon points="{ridge(61, 470, 120, peaks=[(.3, 1.5, .1), (.7, 1.8, .09)])}" fill="#7d8f9b" opacity=".7"/>'
        + '<rect y="400" width="1600" height="200" fill="url(#haze)"/>'
        + f'<polygon points="{ridge(63, 560, 80)}" fill="#5d7a6b"/>'
        + '<ellipse cx="800" cy="720" rx="520" ry="80" fill="#7fb7b0"/>'
        + '<ellipse cx="800" cy="720" rx="520" ry="80" fill="#fff" opacity=".2"/>'
        + f'<polygon points="{ridge(67, 760, 50)}" fill="#3c5e45"/>'
        + terraces(820, ["#4f7a3f", "#5e8a48", "#456d37"]),
        "#ffffff",
    )

    s["bromo"] = scene(
        ("#162447", "#e43f5a", "#f9a26c"), (1220, 420, 50, "#ffe0a8"),
        f'<polygon points="{ridge(71, 380, 60)}" fill="#3a3456" opacity=".8"/>'
        + f'<path d="{volcano(560, 640, 260, 640, 90)}" fill="#4e4661"/>' + smoke(560, 380, "#f3d5cf", .45)
        + f'<path d="{volcano(1050, 640, 300, 520, 20)}" fill="#3d3650"/>'
        + clouds(73, 14, 720, "#f7e8ea", .5)
        + '<rect y="640" width="1600" height="200" fill="url(#haze)"/>'
        + f'<polygon points="{ridge(77, 820, 70)}" fill="#1d1a2b"/>'
        + trees(79, 900, "#100e19", 22, 70, 160),
        "#ffd9d0",
    )

    s["malang"] = scene(
        ("#5fa8d3", "#a8dadc", "#f1faee"), (260, 230, 45, "#fffbe8"),
        clouds(81, 6, 300, "#fff", .75)
        + f'<polygon points="{ridge(83, 500, 140, peaks=[(.65, 1.6, .12)])}" fill="#6a8caf" opacity=".75"/>'
        + f'<polygon points="{ridge(85, 640, 70)}" fill="#4f8a5b"/>'
        + "".join(f'<rect x="{180 + i * 150}" y="{720 + (i % 3) * 18}" width="{70 + (i % 2) * 30}" height="{70}" rx="6" fill="#{c}"/>'
                  f'<path d="M{170 + i * 150},{722 + (i % 3) * 18} l{45 + (i % 2) * 15},-40 l{45 + (i % 2) * 15},40 z" fill="#b5523b"/>'
                  for i, c in enumerate(["f4e1c1", "e9c46a", "f1faee", "f4a261", "f4e1c1", "e9c46a", "f1faee", "f4a261", "e9c46a"]))
        + terraces(800, ["#5c9c48", "#6aad52", "#4f8a3e"]),
    )

    s["bali"] = scene(
        ("#ff9f68", "#ffd3a5", "#fff1d6"), (1100, 300, 55, "#fffbe0"),
        f'<polygon points="{ridge(91, 420, 140, peaks=[(.45, 2.2, .07)])}" fill="#7b8f8f" opacity=".6"/>'
        + '<rect y="380" width="1600" height="200" fill="url(#haze)"/>'
        + terraces(480, ["#7cb342", "#8bc34a", "#689f38", "#9ccc65"])
        + palm(1250, 760, 520, "#2e4a1f", -.12) + palm(1420, 820, 420, "#2e4a1f", .18) + palm(160, 840, 360, "#2e4a1f", .2)
        + '<path d="M600,620 l80,-110 l80,110 z M612,620 h136 v40 h-136z" fill="#5b3a29"/>',
        "#ffffff",
    )

    s["lombok"] = scene(
        ("#2a9df4", "#7cc6fe", "#d9f0ff"), (300, 190, 50, "#fffbe8"),
        clouds(101, 6, 300, "#fff", .8)
        + f'<polygon points="{ridge(103, 470, 110, peaks=[(.7, 2.4, .08)])}" fill="#6d93a8" opacity=".6"/>'
        + sea(500, "#3fd0d4", "#0a7a9a", 12)
        + '<ellipse cx="420" cy="640" rx="260" ry="40" fill="#f6e3b4"/><ellipse cx="420" cy="626" rx="200" ry="30" fill="#5b8c3f"/>'
        + palm(360, 640, 150, "#24402a", .1) + palm(470, 640, 120, "#24402a", -.15)
        + '<g transform="translate(1000,760)"><path d="M-160,0 h320 l-50,50 h-220z" fill="#e85d04"/><rect x="-6" y="-200" width="8" height="200" fill="#5a3825"/><path d="M2,-195 L120,-30 L2,-30z" fill="#fffaf0"/></g>'
        + '<path d="M0,900 C500,860 1000,930 1600,880 L1600,1000 L0,1000Z" fill="#f4e4bc"/>',
    )

    s["malioboro"] = scene(
        ("#0f1b3d", "#2c3e75", "#f08a5d"), (1280, 640, 35, "#ffd28a"),
        "".join(f'<rect x="{i * 120 - 20}" y="{520 - (i * 37) % 160}" width="{110}" height="{600}" fill="#{c}"/>'
                + "".join(f'<rect x="{i * 120 + 5 + k * 30}" y="{560 - (i * 37) % 160 + r * 60}" width="16" height="26" fill="#ffd27a" opacity="{.35 + ((i + k + r) % 3) * .2:.2f}"/>' for k in range(3) for r in range(5))
                for i, c in enumerate(["1d2547", "232c55", "1a2142", "262f5a", "1d2547", "202a52", "1a2142", "262f5a", "1d2547", "232c55", "1a2142", "262f5a", "1d2547", "202a52"]))
        + '<rect y="820" width="1600" height="180" fill="#141a33"/>'
        + "".join(f'<rect x="{80 + i * 230}" y="640" width="8" height="190" fill="#0b0f22"/><circle cx="{84 + i * 230}" cy="636" r="16" fill="#ffd27a"/><circle cx="{84 + i * 230}" cy="636" r="60" fill="#ffd27a" opacity=".18"/>' for i in range(7))
        + "".join(f'<rect x="{i * 160}" y="900" width="90" height="10" rx="5" fill="#ffd27a" opacity=".4"/>' for i in range(10)),
        "#f08a5d",
    )

    s["ubud"] = scene(
        ("#7fb069", "#c5e0a5", "#f3f9e6"), (1300, 180, 40, "#fffbe8"),
        terraces(300, ["#6a994e", "#7fb069", "#588157", "#a7c957"])
        + palm(200, 620, 520, "#2d4a1f", .15) + palm(1400, 660, 480, "#2d4a1f", -.2),
        "#ffffff",
    )
    return s


def render(name: str, svg: str) -> None:
    OUT.mkdir(exist_ok=True)
    html = OUT / f"_{name}.html"
    png = OUT / f"_{name}.png"
    html.write_text(f'<!doctype html><html><body style="margin:0;overflow:hidden">{svg}</body></html>', encoding="utf-8")
    subprocess.run(
        [EDGE, "--headless=new", "--disable-gpu", "--hide-scrollbars", f"--window-size={W},{H}",
         f"--screenshot={png}", html.as_uri()],
        check=True, capture_output=True, timeout=60,
    )
    Image.open(png).convert("RGB").save(OUT / f"{name}.jpg", "JPEG", quality=82, optimize=True, progressive=True)
    html.unlink()
    png.unlink()
    print("ok", name)


if __name__ == "__main__":
    only = set(sys.argv[1:])
    for key, svg in build().items():
        if not only or key in only:
            render(key, svg)
