"""Gera os GIFs animados originais usados como emoticons do chat."""
import math
import os
import struct

W, H = 96, 64
PALETTE = [
    (0, 0, 0), (18, 14, 38), (45, 32, 68), (104, 73, 137),
    (187, 144, 225), (224, 194, 250), (230, 190, 104),
    (255, 232, 166), (246, 239, 255), (77, 141, 101),
    (39, 82, 62), (129, 82, 67), (234, 125, 67),
    (93, 133, 174), (150, 195, 223), (224, 211, 172),
]


def colour(value):
    return min(range(len(PALETTE)), key=lambda i: sum((PALETTE[i][k] - value[k]) ** 2 for k in range(3)))


def draw(kind, frame_no):
    pixels = [0] * (W * H)

    def put(x, y, value):
        x, y = int(x), int(y)
        if 0 <= x < W and 0 <= y < H:
            pixels[y * W + x] = value if isinstance(value, int) else colour(value)

    def rect(x1, y1, x2, y2, value):
        for y in range(int(y1), int(y2) + 1):
            for x in range(int(x1), int(x2) + 1):
                put(x, y, value)

    def disk(cx, cy, radius, value):
        for y in range(int(cy - radius), int(cy + radius) + 1):
            for x in range(int(cx - radius), int(cx + radius) + 1):
                if (x - cx) ** 2 + (y - cy) ** 2 <= radius ** 2:
                    put(x, y, value)

    def line(x1, y1, x2, y2, value):
        steps = max(abs(int(x2 - x1)), abs(int(y2 - y1)), 1)
        for step in range(steps + 1):
            put(x1 + (x2 - x1) * step / steps, y1 + (y2 - y1) * step / steps, value)

    def polygon(points, value):
        low = max(0, int(min(point[1] for point in points)))
        high = min(H - 1, int(max(point[1] for point in points)))
        for y in range(low, high + 1):
            intersections = []
            for index, (x1, y1) in enumerate(points):
                x2, y2 = points[(index + 1) % len(points)]
                if (y1 > y) != (y2 > y):
                    intersections.append(x1 + (y - y1) * (x2 - x1) / (y2 - y1))
            intersections.sort()
            for start, end in zip(intersections[::2], intersections[1::2]):
                for x in range(max(0, int(start)), min(W, int(end) + 1)):
                    put(x, y, value)

    disk(48, 32, 33, 1)
    for i in range(22):
        x, y = (i * 37 + 9) % W, (i * 19 + 3) % H
        if (x - 48) ** 2 + (y - 32) ** 2 < 1040:
            disk(x, y, 1 if (i + frame_no) % 3 else 1.5, 7 if (i + frame_no) % 4 else 5)

    gold, lilac, pale = (230, 190, 104), (187, 144, 225), (246, 239, 255)
    if kind == "moon":
        disk(51, 28, 17, 6); disk(59, 22, 16, 1); disk(35, 48, 2, 8); disk(73, 43, 1, 5)
    elif kind == "star":
        points = []
        for i in range(10):
            angle = -math.pi / 2 + i * math.pi / 5
            radius = (18 if i % 2 == 0 else 8) + (2 if frame_no in (1, 4) and i % 2 == 0 else 0)
            points.append((48 + math.cos(angle) * radius, 31 + math.sin(angle) * radius))
        for y in range(10, 54):
            for x in range(25, 72):
                inside = False
                for i, (x1, y1) in enumerate(points):
                    x2, y2 = points[(i + 1) % len(points)]
                    if (y1 > y) != (y2 > y) and x < (x2 - x1) * (y - y1) / (y2 - y1 + 1e-9) + x1:
                        inside = not inside
                if inside:
                    put(x, y, 7 if frame_no % 2 == 0 else 6)
        disk(48, 31, 3, 8)
    elif kind == "candle":
        rect(39, 29, 57, 54, lilac); rect(36, 53, 60, 56, 6); rect(47, 23, 49, 30, 6)
        flicker = [(45, 24, 12), (46, 20, 10), (43, 22, 14), (47, 18, 10), (44, 21, 14), (46, 19, 11)][frame_no]
        x, y, width = flicker
        for yy in range(y, y + 15):
            size = max(1, int(width * (1 - (yy - y) / 16)))
            rect(48 - size // 2, yy, 48 + size // 2, yy, 6 if yy < y + 6 else 7)
        line(48, 25, 48, 30, 1)
    elif kind == "ghost":
        cy = 27 + (frame_no % 3 - 1) * 2
        disk(48, cy, 17, 8); rect(32, cy, 64, cy + 16, 8)
        for x in (34, 43, 53, 62):
            disk(x, cy + 15, 5, 8)
        disk(42, cy, 2, 1); disk(54, cy, 2, 1); disk(42, cy, 1, 5); disk(54, cy, 1, 5)
    elif kind == "potion":
        line(43, 21, 43, 27, 5); line(53, 21, 53, 27, 5)
        line(43, 27, 34, 35, 5); line(53, 27, 62, 35, 5)
        line(34, 35, 34, 51, 5); line(62, 35, 62, 51, 5); line(34, 51, 62, 51, 5)
        rect(42, 15, 54, 21, 6); rect(36, 39 + frame_no % 3, 60, 49, 3)
        disk(42 + frame_no % 4, 36 - frame_no % 2 * 3, 2, 7)
        disk(53 - frame_no % 3, 33 - frame_no % 3 * 2, 2, 6)
    elif kind == "crystal":
        disk(48, 30, 21, 3); disk(48, 30, 17, 4); disk(48, 30, 12, 5); disk(48, 30, 7, 4)
        disk(38, 20, 4, 8); disk(58, 39, 3, 7 if frame_no % 2 else 6)
        line(39, 49, 57, 49, gold); line(43, 52, 53, 52, 4); line(47, 50, 49, 50, 7)
    disk(15 + frame_no * 13 % 68, 10 + frame_no * 7 % 42, 1, pale)
    return pixels


def lzw(indices):
    # Clear before every literal keeps the GIF LZW code width fixed at five bits.
    codes = []
    for value in indices:
        codes.extend((16, value))
    codes.append(17)
    accumulator = bit_count = 0
    encoded = bytearray()
    for code in codes:
        accumulator |= code << bit_count
        bit_count += 5
        while bit_count >= 8:
            encoded.append(accumulator & 255)
            accumulator >>= 8
            bit_count -= 8
    if bit_count:
        encoded.append(accumulator & 255)
    chunks = bytearray()
    for start in range(0, len(encoded), 255):
        part = encoded[start:start + 255]
        chunks.append(len(part)); chunks.extend(part)
    chunks.append(0)
    return bytes(chunks)


def save_gif(path, kind):
    data = bytearray(b"GIF89a")
    data.extend(struct.pack("<HHBBB", W, H, 0xF3, 0, 0))
    for rgb in PALETTE:
        data.extend(bytes(rgb))
    for frame_no in range(6):
        data.extend(b"!\xF9\x04\x09" + struct.pack("<H", 9) + b"\x00\x00")
        data.extend(b"," + struct.pack("<HHHHB", 0, 0, W, H, 0))
        data.extend(b"\x04" + lzw(draw(kind, frame_no)))
    data.extend(b";")
    with open(path, "wb") as output:
        output.write(data)


def save_elf_king_gif(path):
    size = 96

    def render(frame_no):
        pixels = [0] * (size * size)

        def put(x, y, value):
            x, y = int(x), int(y)
            if 0 <= x < size and 0 <= y < size:
                pixels[y * size + x] = value

        def disk(cx, cy, radius, value):
            for y in range(int(cy - radius), int(cy + radius) + 1):
                for x in range(int(cx - radius), int(cx + radius) + 1):
                    if (x - cx) ** 2 + (y - cy) ** 2 <= radius ** 2:
                        put(x, y, value)

        def rect(x1, y1, x2, y2, value):
            for y in range(int(y1), int(y2) + 1):
                for x in range(int(x1), int(x2) + 1):
                    put(x, y, value)

        def polygon(points, value):
            for y in range(max(0, int(min(p[1] for p in points))), min(size, int(max(p[1] for p in points)) + 1)):
                crosses = []
                for index, (x1, y1) in enumerate(points):
                    x2, y2 = points[(index + 1) % len(points)]
                    if (y1 > y) != (y2 > y):
                        crosses.append(x1 + (y - y1) * (x2 - x1) / (y2 - y1))
                crosses.sort()
                for left, right in zip(crosses[::2], crosses[1::2]):
                    for x in range(max(0, int(left)), min(size, int(right) + 1)):
                        put(x, y, value)

        def line(x1, y1, x2, y2, value):
            steps = max(abs(int(x2 - x1)), abs(int(y2 - y1)), 1)
            for step in range(steps + 1):
                put(x1 + (x2 - x1) * step / steps, y1 + (y2 - y1) * step / steps, value)

        # Moldura escura, orelhas alongadas e rosto élfico.
        disk(48, 48, 46, 1)
        disk(48, 48, 42, 2)
        for i in range(12):
            x, y = (i * 31 + 13) % size, (i * 47 + 7) % size
            if (x - 48) ** 2 + (y - 48) ** 2 < 1700:
                disk(x, y, 1, 7 if i % 2 else 5)
        polygon([(32, 39), (6, 20), (17, 56), (37, 68)], 9)
        polygon([(64, 39), (90, 20), (79, 56), (59, 68)], 9)
        polygon([(30, 43), (14, 29), (22, 53), (35, 60)], 10)
        polygon([(66, 43), (82, 29), (74, 53), (61, 60)], 10)
        disk(48, 52, 28, 10)
        disk(48, 54, 23, 15)
        # Cabelos de folhas emolduram as têmporas.
        polygon([(23, 52), (21, 31), (33, 20), (41, 33), (36, 58), (28, 68)], 10)
        polygon([(73, 52), (75, 31), (63, 20), (55, 33), (60, 58), (68, 68)], 10)
        polygon([(26, 35), (32, 24), (41, 31), (48, 20), (56, 31), (65, 24), (71, 38), (64, 46), (31, 46)], 9)
        # Coroa dourada com joias e três pontas.
        polygon([(23, 36), (22, 14), (37, 27), (48, 7), (59, 27), (74, 14), (73, 36)], 6)
        rect(23, 33, 73, 40, 6)
        line(24, 36, 72, 36, 7)
        disk(30, 32, 3, 8); disk(48, 26, 4, 8); disk(66, 32, 3, 8)
        # Olhos, sobrancelhas, nariz e sorriso.
        rect(35, 51, 42, 53, 1); rect(54, 51, 61, 53, 1)
        disk(39, 52, 1, 7); disk(57, 52, 1, 7)
        line(39, 63, 48, 65, 12); line(48, 65, 57, 63, 12)
        polygon([(34, 76), (48, 68), (62, 76), (72, 94), (24, 94)], 3)
        line(34, 78, 48, 72, 6); line(62, 78, 48, 72, 6)
        sparkle_x = (30, 38, 48, 57, 67, 60)[frame_no]
        sparkle_y = (11, 7, 12, 8, 12, 6)[frame_no]
        disk(sparkle_x, sparkle_y, 3 if frame_no in (1, 4) else 2, 7)
        line(sparkle_x - 5, sparkle_y, sparkle_x + 5, sparkle_y, 8)
        line(sparkle_x, sparkle_y - 5, sparkle_x, sparkle_y + 5, 8)
        return pixels

    data = bytearray(b"GIF89a")
    data.extend(struct.pack("<HHBBB", size, size, 0xF3, 0, 0))
    for rgb in PALETTE:
        data.extend(bytes(rgb))
    for frame_no in range(6):
        data.extend(b"!\xF9\x04\x09" + struct.pack("<H", 10) + b"\x00\x00")
        data.extend(b"," + struct.pack("<HHHHB", 0, 0, size, size, 0))
        data.extend(b"\x04" + lzw(render(frame_no)))
    data.extend(b";")
    with open(path, "wb") as output:
        output.write(data)


if __name__ == "__main__":
    target = os.path.join(os.path.dirname(__file__), "..", "assets", "chat", "gifs")
    os.makedirs(target, exist_ok=True)
    for filename, design in (("lua-brilhante", "moon"), ("estrela-piscando", "star"),
                             ("vela-tremulando", "candle"), ("fantasma-flutuando", "ghost"),
                             ("pocao-borbulhando", "potion"), ("cristal-brilhando", "crystal")):
        save_gif(os.path.join(target, filename + ".gif"), design)
    avatar_target = os.path.join(target, "..", "avatars")
    os.makedirs(avatar_target, exist_ok=True)
    save_elf_king_gif(os.path.join(avatar_target, "rei-elfo.gif"))
