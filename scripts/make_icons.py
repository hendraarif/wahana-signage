"""Generate PNG icons/player banner for Wahana Signage (pure Python, no deps)."""
import os
import struct
import zlib

OUT_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'clients', 'web-vidaa', 'icons')

BG = (11, 18, 32)        # #0b1220
ACCENT = (245, 158, 11)  # #f59e0b
EDGE = (30, 41, 59)      # #1e293b


def is_in_rounded_rect(x, y, w, h, r):
    if x < 0 or y < 0 or x >= w or y >= h:
        return False
    if x < r and y < r:
        return (x - r) ** 2 + (y - r) ** 2 <= r * r
    if x >= w - r and y < r:
        return (x - (w - r - 1)) ** 2 + (y - r) ** 2 <= r * r
    if x < r and y >= h - r:
        return (x - r) ** 2 + (y - (h - r - 1)) ** 2 <= r * r
    if x >= w - r and y >= h - r:
        return (x - (w - r - 1)) ** 2 + (y - (h - r - 1)) ** 2 <= r * r
    return True


def is_in_triangle(px, py, ax, ay, bx, by, cx, cy):
    d1 = (px - bx) * (ay - by) - (ax - bx) * (py - by)
    d2 = (px - cx) * (by - cy) - (bx - cx) * (py - cy)
    d3 = (px - ax) * (cy - ay) - (cx - ax) * (py - ay)
    neg = (d1 < 0) or (d2 < 0) or (d3 < 0)
    pos = (d1 > 0) or (d2 > 0) or (d3 > 0)
    return not (neg and pos)


def render(w, h, ss=3, radius_frac=0.18, full_bleed=False):
    """Supersampled render; returns RGBA bytes rows."""
    W, H = w * ss, h * ss
    # Shape config in normalized coords
    radius = radius_frac * min(W, H)
    if full_bleed:
        radius = 0
    # Play triangle centered, slightly shifted right for optical balance
    cx, cy = W * 0.5, H * 0.5
    size = min(W, H) * 0.42
    ax, ay = cx - size * 0.42, cy - size * 0.62
    bx, by = cx - size * 0.42, cy + size * 0.62
    tx, ty = cx + size * 0.68, cy

    # Ring border
    border = max(1.0, min(W, H) * 0.022)

    rows = []
    for y in range(h):
        row = bytearray()
        for x in range(w):
            r_acc = g_acc = b_acc = a_acc = 0
            for sy in range(ss):
                for sx in range(ss):
                    px = x * ss + sx
                    py = y * ss + sy
                    inside = is_in_rounded_rect(px, py, W, H, radius)
                    if not inside:
                        continue
                    r, g, b = BG
                    # border inside rounded rect
                    inside_inner = is_in_rounded_rect(px, py, W, H, radius)
                    # edge ring: distance to boundary approximated by checking smaller rect
                    if not is_in_rounded_rect(px, py, W, H, radius) is False:
                        pass
                    # ring: point within border of the outer boundary
                    in_core = is_in_rounded_rect(px - border, py - border, W - 2 * border, H - 2 * border,
                                                 max(0, radius - border)) if px >= border and py >= border else False
                    if not in_core:
                        r, g, b = EDGE
                    if is_in_triangle(px, py, ax, ay, bx, by, tx, ty):
                        r, g, b = ACCENT
                    r_acc += r
                    g_acc += g
                    b_acc += b
                    a_acc += 255
            n = ss * ss
            row += bytes((r_acc // n, g_acc // n, b_acc // n, a_acc // n))
        rows.append(bytes(row))
    return rows


def write_png(path, w, h, rows):
    def chunk(tag, data):
        c = struct.pack('>I', len(data)) + tag + data
        c += struct.pack('>I', zlib.crc32(tag + data) & 0xffffffff)
        return c
    raw = b''.join(b'\x00' + r for r in rows)
    png = b'\x89PNG\r\n\x1a\n'
    png += chunk(b'IHDR', struct.pack('>IIBBBBB', w, h, 8, 6, 0, 0, 0))
    png += chunk(b'IDAT', zlib.compress(raw, 9))
    png += chunk(b'IEND', b'')
    with open(path, 'wb') as f:
        f.write(png)
    print('wrote', path, w, 'x', h, len(png), 'bytes')


def main():
    os.makedirs(OUT_DIR, exist_ok=True)
    write_png(os.path.join(OUT_DIR, 'icon-192.png'), 192, 192, render(192, 192, ss=3))
    write_png(os.path.join(OUT_DIR, 'icon-512.png'), 512, 512, render(512, 512, ss=2))
    write_png(os.path.join(OUT_DIR, 'icon-180.png'), 180, 180, render(180, 180, ss=3))
    write_png(os.path.join(OUT_DIR, 'banner-320x180.png'), 320, 180, render(320, 180, ss=2))


if __name__ == '__main__':
    main()
