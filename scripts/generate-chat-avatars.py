"""Desenha os retratos originais do chat em SVG, sem imagens externas."""
from pathlib import Path

OUT = Path(__file__).resolve().parents[1] / "assets" / "chat" / "avatars"
OUT.mkdir(parents=True, exist_ok=True)

PORTRAITS = {
    "saci": ("Saci",
        '<path d="M21 49Q15 27 36 22Q46 14 59 22Q81 28 75 55L67 72H29Z" fill="#321d19" stroke="#18121e" stroke-width="4"/>',
        '<ellipse cx="48" cy="51" rx="23" ry="27" fill="#925239" stroke="#4b3029" stroke-width="3"/>',
        '<path d="M20 35Q43 27 76 35L70 21Q51 9 29 20Z" fill="#b52c42" stroke="#e27568" stroke-width="3"/><path d="M26 31Q45 25 70 31" fill="none" stroke="#f2c35d" stroke-width="3"/><path d="M31 47Q38 43 43 47M56 47Q62 44 66 48" stroke="#1c1820" stroke-width="3" stroke-linecap="round"/><path d="M32 60Q39 68 48 62" fill="none" stroke="#edb47d" stroke-width="3"/><path d="M53 56L65 59L55 64" fill="#322027" stroke="#1b1720" stroke-width="2"/><path d="M64 26Q78 17 73 12" fill="none" stroke="#e3dbd1" stroke-width="3" stroke-linecap="round"/>'),
    "lobisomem": ("Lobisomem",
        '<path d="M23 42L12 12L37 27Q48 20 59 27L84 10L75 46L74 70H24Z" fill="#65596f" stroke="#29212f" stroke-width="4"/>',
        '<path d="M25 43Q25 27 48 26Q72 28 72 48L67 63Q60 76 48 76Q35 73 29 62Z" fill="#aaa0a0" stroke="#514752" stroke-width="3"/><ellipse cx="48" cy="63" rx="20" ry="12" fill="#77656a"/>',
        '<path d="M31 45L42 43M55 43L66 45" stroke="#26202a" stroke-width="4" stroke-linecap="round"/><ellipse cx="37" cy="48" rx="4" ry="3" fill="#f5bf50"/><ellipse cx="60" cy="48" rx="4" ry="3" fill="#f5bf50"/><path d="M40 62Q48 55 56 62Q48 70 40 62Z" fill="#d6c3bd" stroke="#514752" stroke-width="2"/><path d="M47 61L49 61" stroke="#241c26" stroke-width="4"/><path d="M30 36L39 31M66 35L59 31" stroke="#d8d2d4" stroke-width="3"/>'),
    "iara": ("Iara",
        '<path d="M18 65Q13 36 29 20Q45 5 62 18Q83 35 77 68L68 78H27Z" fill="#147c7d" stroke="#153d4d" stroke-width="4"/><path d="M24 44Q12 53 22 72M70 38Q84 53 73 68" fill="none" stroke="#72d1bd" stroke-width="7" stroke-linecap="round"/>',
        '<ellipse cx="48" cy="50" rx="22" ry="27" fill="#c58b68" stroke="#704c4b" stroke-width="3"/>',
        '<path d="M28 35Q48 27 68 36" fill="none" stroke="#ddbf73" stroke-width="4"/><path d="M33 48Q39 44 44 48M54 48Q60 44 65 48" fill="none" stroke="#193f49" stroke-width="3" stroke-linecap="round"/><circle cx="39" cy="49" r="2" fill="#c6edcf"/><circle cx="60" cy="49" r="2" fill="#c6edcf"/><path d="M42 62Q49 66 56 61" fill="none" stroke="#7d3e55" stroke-width="3" stroke-linecap="round"/><path d="M34 27Q39 12 48 22Q56 10 63 27" fill="#79c9a8" stroke="#c4e6b5" stroke-width="2"/><circle cx="48" cy="21" r="4" fill="#f5dda0"/>'),
    "curupira": ("Curupira",
        '<path d="M20 57Q8 27 30 19L23 8L40 17L48 3L55 18L74 9L67 25Q88 37 74 65L65 76H28Z" fill="#c34d2e" stroke="#752c2e" stroke-width="4"/><path d="M28 33Q17 18 14 31Q17 41 28 42M68 33Q80 17 83 31Q80 41 68 42" fill="#ef9040" stroke="#9d3b2e" stroke-width="3"/>',
        '<ellipse cx="48" cy="52" rx="22" ry="26" fill="#a75b37" stroke="#62382e" stroke-width="3"/>',
        '<path d="M31 47Q38 42 44 47M54 47Q60 42 66 47" stroke="#351e21" stroke-width="4" stroke-linecap="round"/><circle cx="38" cy="48" r="2" fill="#f6cd67"/><circle cx="60" cy="48" r="2" fill="#f6cd67"/><path d="M41 62Q48 66 56 61" fill="none" stroke="#f1bd83" stroke-width="3" stroke-linecap="round"/><path d="M30 31L22 26M66 30L74 24" stroke="#e2c976" stroke-width="3"/>'),
    "caipora": ("Caipora",
        '<path d="M20 62Q14 33 30 22Q47 11 65 20Q81 31 76 66L68 77H27Z" fill="#263b2f" stroke="#171e22" stroke-width="4"/><path d="M24 37Q12 26 22 20Q29 10 36 21Q42 9 49 19Q57 7 64 19Q78 14 76 31" fill="#394e38" stroke="#71815a" stroke-width="3"/>',
        '<ellipse cx="48" cy="51" rx="22" ry="26" fill="#b1764a" stroke="#633f33" stroke-width="3"/>',
        '<path d="M28 30Q48 21 68 31" fill="none" stroke="#90ae62" stroke-width="5"/><path d="M36 46Q41 43 45 47M53 47Q59 43 64 47" stroke="#211e20" stroke-width="3" stroke-linecap="round"/><circle cx="40" cy="48" r="2" fill="#d8cf89"/><circle cx="59" cy="48" r="2" fill="#d8cf89"/><path d="M43 62Q49 66 55 62" fill="none" stroke="#4c2828" stroke-width="3"/><path d="M65 22Q75 6 80 14Q78 25 68 29Z" fill="#d1a95e" stroke="#f0d88a" stroke-width="2"/><path d="M29 30Q24 20 18 24" fill="none" stroke="#b4cf77" stroke-width="4"/>'),
    "mula-sem-cabeca": ("Mula sem cabeça",
        '<path d="M26 50L20 16L38 28L47 20L57 28L76 12L69 51L75 72L61 81H33L22 70Z" fill="#754238" stroke="#30232b" stroke-width="4"/><path d="M24 52Q13 38 19 25M68 52Q83 37 77 24" fill="none" stroke="#ef7e38" stroke-width="7" stroke-linecap="round"/>',
        '<path d="M29 39Q48 26 67 40L64 65Q57 76 48 77Q37 74 31 64Z" fill="#a66b52" stroke="#513b3c" stroke-width="3"/><ellipse cx="48" cy="62" rx="18" ry="10" fill="#704a47"/>',
        '<path d="M34 46L43 44M54 44L63 46" stroke="#2a1b24" stroke-width="4" stroke-linecap="round"/><ellipse cx="39" cy="48" rx="4" ry="3" fill="#ffc54a"/><ellipse cx="59" cy="48" rx="4" ry="3" fill="#ffc54a"/><path d="M42 63Q48 67 54 63M32 60L39 60M58 60L65 60" stroke="#ead3b9" stroke-width="3" stroke-linecap="round"/><path d="M21 19Q18 11 24 8M77 17Q82 9 78 5" fill="none" stroke="#ffd168" stroke-width="4"/>'),
    "boitata": ("Boitatá",
        '<path d="M18 68Q10 40 26 23Q36 12 48 22Q60 9 72 26Q84 43 77 69Q65 82 48 78Q30 82 18 68Z" fill="#467d44" stroke="#1e392e" stroke-width="4"/><path d="M24 34Q48 17 72 34" fill="none" stroke="#f1c052" stroke-width="5"/>',
        '<ellipse cx="48" cy="52" rx="23" ry="25" fill="#7da64d" stroke="#31553d" stroke-width="3"/>',
        '<path d="M29 45Q39 39 45 45M52 45Q59 39 67 45" fill="none" stroke="#24392d" stroke-width="4"/><ellipse cx="38" cy="47" rx="4" ry="4" fill="#ffd64d"/><ellipse cx="59" cy="47" rx="4" ry="4" fill="#ffd64d"/><path d="M46 49L50 49L48 59Z" fill="#3b623d"/><path d="M40 65Q48 68 56 64" fill="none" stroke="#38452d" stroke-width="3"/><circle cx="28" cy="60" r="2" fill="#f1d271"/><circle cx="68" cy="60" r="2" fill="#f1d271"/><circle cx="35" cy="70" r="2" fill="#f1d271"/><circle cx="61" cy="70" r="2" fill="#f1d271"/>'),
    "cuca": ("Cuca",
        '<path d="M18 61Q9 36 26 21Q48 5 69 20Q87 36 76 67L66 79H27Z" fill="#5c7152" stroke="#293a36" stroke-width="4"/><path d="M26 30Q15 20 20 12Q34 13 39 23Q52 7 61 20Q79 13 79 29" fill="#db793e" stroke="#8e4938" stroke-width="4"/><path d="M25 26L71 26L63 34H31Z" fill="#352343" stroke="#b894d2" stroke-width="2"/><path d="M48 8L68 27L28 27Z" fill="#46325d" stroke="#d4b3eb" stroke-width="3"/>',
        '<path d="M27 44Q48 31 69 44L66 64Q58 75 48 76Q35 73 30 63Z" fill="#799361" stroke="#354b3c" stroke-width="3"/><ellipse cx="48" cy="62" rx="19" ry="9" fill="#a3ae73"/>',
        '<path d="M31 45Q39 41 45 46M52 46Q58 41 66 45" stroke="#27362d" stroke-width="4" stroke-linecap="round"/><circle cx="38" cy="47" r="3" fill="#f3d367"/><circle cx="59" cy="47" r="3" fill="#f3d367"/><path d="M41 63Q48 68 55 63" fill="none" stroke="#43543c" stroke-width="3"/><circle cx="38" cy="61" r="2" fill="#343c34"/><circle cx="58" cy="61" r="2" fill="#343c34"/><path d="M33 37L39 35M57 35L64 37" stroke="#e3ae62" stroke-width="3"/>'),
    "boto-cor-de-rosa": ("Boto cor-de-rosa",
        '<path d="M21 62Q16 37 30 23Q48 10 67 23Q82 38 75 65L65 77H29Z" fill="#b75277" stroke="#542a4a" stroke-width="4"/><path d="M25 38Q13 28 19 20Q28 20 34 29M71 37Q83 28 78 19Q69 20 64 29" fill="#f09bb2" stroke="#a24a75" stroke-width="3"/><path d="M22 69Q48 79 74 68" fill="none" stroke="#6ac5c1" stroke-width="5"/>',
        '<ellipse cx="48" cy="51" rx="22" ry="27" fill="#e6a9a0" stroke="#935d69" stroke-width="3"/>',
        '<path d="M24 31Q47 21 72 31L67 17Q48 9 29 18Z" fill="#f0e4d5" stroke="#a98b78" stroke-width="3"/><path d="M27 29Q48 23 69 29" stroke="#deb95f" stroke-width="4"/><path d="M33 47Q39 43 44 47M54 47Q60 43 65 47" stroke="#563247" stroke-width="3" stroke-linecap="round"/><circle cx="39" cy="48" r="2" fill="#f8e7ad"/><circle cx="59" cy="48" r="2" fill="#f8e7ad"/><path d="M44 61Q48 65 52 61" fill="none" stroke="#a44768" stroke-width="3"/><path d="M40 69Q48 73 56 69" fill="none" stroke="#a94f71" stroke-width="2"/>'),
    "fantasma": ("Fantasma",
        '<path d="M23 74V43Q23 20 48 17Q73 20 73 43V74L64 68L56 76L48 68L39 76L31 68Z" fill="#ddd8e9" stroke="#7f7694" stroke-width="4"/><path d="M29 42Q36 30 48 30Q61 30 68 42" fill="none" stroke="#f8edff" stroke-width="4"/>',
        '<ellipse cx="48" cy="49" rx="20" ry="22" fill="#ece9f4" opacity=".9"/>',
        '<ellipse cx="40" cy="48" rx="3" ry="5" fill="#342c4a"/><ellipse cx="57" cy="48" rx="3" ry="5" fill="#342c4a"/><path d="M42 61Q48 66 54 61" fill="none" stroke="#80618d" stroke-width="3" stroke-linecap="round"/><path d="M29 30L22 24M67 31L74 25" stroke="#c8a8e5" stroke-width="3"/><path d="M34 18L36 12M62 21L68 15" stroke="#f1d783" stroke-width="2"/><circle cx="34" cy="17" r="2" fill="#fff2b7"/><circle cx="68" cy="14" r="2" fill="#fff2b7"/>'),
}

for key, (label, back, face, front) in PORTRAITS.items():
    svg = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" role="img" aria-labelledby="title">
<title id="title">{label}</title>
<defs><radialGradient id="night"><stop stop-color="#413055"/><stop offset="1" stop-color="#171323"/></radialGradient></defs>
<circle cx="48" cy="48" r="46" fill="url(#night)" stroke="#c6a96c" stroke-width="2"/>
<circle cx="48" cy="48" r="40" fill="none" stroke="#9471af" stroke-opacity=".45"/>
<path d="M10 70Q17 63 21 71T32 70M65 72Q75 60 81 71" fill="none" stroke="#b89a69" stroke-opacity=".45" stroke-width="2"/>
{back}{face}{front}
<path d="M15 49L18 46L21 49L18 52ZM76 58L79 55L82 58L79 61Z" fill="#f2d88e" opacity=".8"/>
</svg>'''
    (OUT / f"{key}.svg").write_text(svg, encoding="utf-8")

witch = '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" role="img" aria-labelledby="title">
<title id="title">Bruxa moderadora</title>
<defs><radialGradient id="night"><stop stop-color="#4c345e"/><stop offset="1" stop-color="#171323"/></radialGradient></defs>
<circle cx="48" cy="48" r="46" fill="url(#night)" stroke="#d3b36e" stroke-width="2"/>
<path d="M20 54Q17 29 37 26Q48 18 61 27Q79 33 75 63L66 80H29Z" fill="#32223c" stroke="#a984c8" stroke-width="3"/>
<ellipse cx="48" cy="53" rx="22" ry="26" fill="#bb806b" stroke="#634457" stroke-width="3"/>
<path d="M13 37L49 5L83 38Q49 31 13 37Z" fill="#30213f" stroke="#c3a2df" stroke-width="3"/>
<path d="M14 37Q48 32 83 38L80 44Q48 38 17 44Z" fill="#6d4b80" stroke="#e0c47d" stroke-width="2"/>
<path d="M34 49Q40 45 45 49M53 49Q59 45 64 49" fill="none" stroke="#302239" stroke-width="3" stroke-linecap="round"/>
<circle cx="40" cy="50" r="2" fill="#e3c96e"/><circle cx="58" cy="50" r="2" fill="#e3c96e"/>
<path d="M44 65Q49 69 55 64" fill="none" stroke="#65374d" stroke-width="3" stroke-linecap="round"/>
<path d="M47 21L52 14L56 21L63 22L57 27L59 34L52 30L46 34L47 27L41 23Z" fill="#f0d176"/>
<path d="M18 58L22 54L26 58L22 62ZM73 60L77 56L81 60L77 64Z" fill="#f0d176"/>
</svg>'''
(OUT / "bruxa.svg").write_text(witch, encoding="utf-8")
