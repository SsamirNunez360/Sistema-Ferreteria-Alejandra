"""
Genera los diagramas de la base de datos a partir de las migraciones de Laravel.
Uso (desde la raíz del repositorio, con Graphviz instalado: brew install graphviz):
    python3 docs/diagramas/generar.py
Crea modelo-logico y modelo-fisico en SVG, PNG y PDF dentro de docs/diagramas/.
"""
import html, subprocess
import re, glob, json, os
RAIZ = os.path.dirname(os.path.abspath(__file__))
files = sorted(glob.glob(os.path.join(RAIZ, '../../backend/database/migrations/*.php')))
tablas = {}
for f in files:
    s = open(f).read()
    for m in re.finditer(r"Schema::create\('(\w+)', function \(Blueprint \$table\) \{(.*?)\n\s*\}\);", s, re.S):
        t, body = m.group(1), m.group(2)
        if t in ('password_reset_tokens', 'sessions'): continue
        cols = []
        for line in body.split('\n'):
            line = line.strip()
            mm = re.match(r"\$table->(\w+)\((.*?)\)(.*);", line)
            if not mm: continue
            meth, args, mods = mm.groups()
            a = [x.strip().strip("'") for x in re.findall(r"'[^']*'|\[[^\]]*\]|[\d]+", args)]
            nul = '->nullable()' in mods
            uni = '->unique()' in mods
            ref = re.search(r"constrained\('(\w+)'\)", mods)
            def add(n, tipo, **k): cols.append(dict(n=n, t=tipo, nul=k.get('nul', nul), uni=k.get('uni', uni), pk=k.get('pk', False), fk=k.get('fk')))
            if meth == 'id': add('id', 'bigint', pk=True, nul=False)
            elif meth == 'foreignId': add(a[0], 'bigint', fk=ref.group(1) if ref else None)
            elif meth == 'string': add(a[0], f"varchar({a[1] if len(a)>1 else 255})")
            elif meth == 'enum': add(a[0], 'enum')
            elif meth == 'decimal': add(a[0], 'decimal(10,2)')
            elif meth in ('text', 'boolean', 'date', 'json', 'longText'): add(a[0], {'boolean': 'tinyint(1)'}.get(meth, meth))
            elif meth == 'dateTime': add(a[0], 'datetime')
            elif meth == 'timestamp': add(a[0], 'timestamp')
            elif meth == 'unsignedSmallInteger': add(a[0], 'smallint')
            elif meth == 'unsignedBigInteger': add(a[0], 'bigint')
            elif meth == 'timestamps': add('created_at', 'timestamp', nul=True); add('updated_at', 'timestamp', nul=True)
            elif meth == 'softDeletes': add('deleted_at', 'timestamp', nul=True)
            elif meth == 'rememberToken': add('remember_token', 'varchar(100)', nul=True)
            elif meth == 'nullableMorphs': add(a[0]+'_type', 'varchar(255)', nul=True); add(a[0]+'_id', 'bigint', nul=True)
            elif meth == 'morphs': add(a[0]+'_type', 'varchar(255)', nul=False); add(a[0]+'_id', 'bigint', nul=False)
            elif meth == 'index': pass
            else: print('??', t, meth)
        tablas[t] = cols

T = tablas
MOD = {
 'Núcleo': ('#52606D', ['roles', 'users', 'bitacoras']),
 '1 · Productos e inventario': ('#E8590C', ['categorias', 'productos', 'movimientos_inventario']),
 '2 · Cotizaciones': ('#2B6CB0', ['cotizaciones', 'cotizacion_detalles']),
 '3 · Pedidos en línea': ('#2F855A', ['pedidos', 'pedido_detalles']),
 '4 · Clientes y crédito': ('#B7791F', ['clientes', 'abonos']),
 '5 · Ventas (POS)': ('#9B2C2C', ['ventas', 'venta_detalles', 'cortes_caja']),
}
AUD = {'created_by', 'updated_by', 'deleted_by', 'created_at', 'updated_at', 'deleted_at'}
color = {t: c for _, (c, ts) in MOD.items() for t in ts}
# Las tablas internas de Laravel (cache, jobs, sesiones, tokens) no se dibujan.
T = {t: c for t, c in T.items() if t in color}
F = 'Inter'
def tabla(t, completo):
    c = color[t]
    filas = [f'<TR><TD BGCOLOR="{c}" COLSPAN="3" ALIGN="LEFT"><FONT COLOR="white" POINT-SIZE="13"><B>{t}</B></FONT></TD></TR>']
    for col in T[t]:
        if not completo and col['n'] in AUD: continue
        if not completo and not (col['pk'] or col['fk']): continue
        clave = 'PK' if col['pk'] else ('FK' if col['fk'] and col['n'] not in AUD else ('FK' if col['fk'] else ''))
        if col['uni'] and not clave: clave = 'UQ'
        gris = col['n'] in AUD
        fc = '#9AA5B1' if gris else '#1F2933'
        nombre = f"<B>{col['n']}</B>" if col['pk'] else col['n']
        tipo = col['t'] + (' ?' if col['nul'] else '')
        filas.append(f'<TR><TD PORT="{col["n"]}" ALIGN="LEFT" WIDTH="26">{f'<FONT COLOR="{c}" POINT-SIZE="9"><B>{clave}</B></FONT>' if clave else ' '}</TD>'
                     f'<TD ALIGN="LEFT"><FONT COLOR="{fc}">{nombre}</FONT></TD><TD ALIGN="LEFT"><FONT COLOR="#7B8794" POINT-SIZE="9">{html.escape(tipo)}</FONT></TD></TR>')
    return f'"{t}" [label=<<TABLE BORDER="1" COLOR="{c}" CELLBORDER="0" CELLSPACING="0" CELLPADDING="4" BGCOLOR="white">{"".join(filas)}</TABLE>>];'

def generar(nombre, completo):
    L = [f'digraph ER {{ graph [rankdir=TB, splines=true, nodesep=0.45, ranksep=0.9, newrank=true, concentrate=false, fontname="{F}", bgcolor="white", pad=0.4, label=<<B>Ferretería Alejandra — Modelo {"físico" if completo else "lógico (claves)"}</B><BR/><FONT POINT-SIZE="10" COLOR="#52606D">created_by, updated_by y deleted_by → users en todas las tablas con auditoría (líneas omitidas). ? = admite nulo · PK clave primaria · FK clave foránea · UQ único</FONT>>, labelloc=t, fontsize=18];',
         f'node [shape=plain, fontname="{F}", fontsize=11]; edge [color="#7B8794", arrowsize=0.8, fontname="{F}"];']
    for i, (m, (c, ts)) in enumerate(MOD.items()):
        L.append(f'subgraph cluster_{i} {{ label=<<B>{html.escape(m)}</B>>; fontcolor="{c}"; color="{c}"; style="rounded,dashed"; fontsize=13; margin=14;')
        L += [tabla(t, completo) for t in ts]
        L.append('}')
    for t, cols in T.items():
        for col in cols:
            if col['fk'] and col['n'] not in AUD:
                cola = 'teeodot' if col['nul'] else 'teetee'
                L.append(f'"{col["fk"]}" -> "{t}" [dir=both, arrowhead=crow, arrowtail={cola}, tooltip="{t}.{col["n"]} → {col["fk"]}.id"];')
    L.append('}')
    open(os.path.join(RAIZ, f'{nombre}.dot'), 'w').write('\n'.join(L))
    for fmt in ('svg', 'png', 'pdf'):
        subprocess.run(['dot', f'-T{fmt}', '-Gdpi=150' if fmt == 'png' else '-Gdpi=72', os.path.join(RAIZ, f'{nombre}.dot'), '-o', os.path.join(RAIZ, f'{nombre}.{fmt}')], check=True)
generar('modelo-fisico', True)
generar('modelo-logico', False)

for f in ('modelo-fisico', 'modelo-logico'):
    os.remove(os.path.join(RAIZ, f + '.dot'))
