"""Generate Android launcher/banner resources for Wahana Signage (pure Python)."""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from make_icons import render, write_png  # noqa: E402

BASE = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'clients', 'android-tv', 'icon-patch', 'res')

LAUNCHER = {
    'mipmap-mdpi': 48,
    'mipmap-hdpi': 72,
    'mipmap-xhdpi': 96,
    'mipmap-xxhdpi': 144,
    'mipmap-xxxhdpi': 192,
}
FOREGROUND = {
    'mipmap-mdpi': 108,
    'mipmap-hdpi': 162,
    'mipmap-xhdpi': 216,
    'mipmap-xxhdpi': 324,
    'mipmap-xxxhdpi': 432,
}


def main():
    for folder, size in LAUNCHER.items():
        d = os.path.join(BASE, folder)
        os.makedirs(d, exist_ok=True)
        rows = render(size, size, ss=2)
        write_png(os.path.join(d, 'ic_launcher.png'), size, size, rows)
        write_png(os.path.join(d, 'ic_launcher_round.png'), size, size, rows)

    for folder, size in FOREGROUND.items():
        d = os.path.join(BASE, folder)
        os.makedirs(d, exist_ok=True)
        rows = render(size, size, ss=2, radius_frac=0.22)
        write_png(os.path.join(d, 'ic_launcher_foreground.png'), size, size, rows)

    d = os.path.join(BASE, 'drawable')
    os.makedirs(d, exist_ok=True)
    write_png(os.path.join(d, 'banner.png'), 320, 180, render(320, 180, ss=2, full_bleed=True))


if __name__ == '__main__':
    main()
