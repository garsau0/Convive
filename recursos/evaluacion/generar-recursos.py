"""Deriva tablas y gráficos de los informes locales sin copiar evidencias privadas."""
import csv
import html
import json
from pathlib import Path

root = Path(__file__).resolve().parents[3]
src = root / 'pruebas-e2e/informes'
out = Path(__file__).parent
graphs = out / 'graficos'
graphs.mkdir(exist_ok=True)
historic = json.loads((src/'resumen-historico-e0-e3/resumen-historico.json').read_text())
def readcsv(path):
    with path.open(encoding='utf8', newline='') as f:
        return list(csv.DictReader(f))
def writecsv(name, rows, columns):
    with (out/name).open('w', encoding='utf8', newline='') as f:
        w = csv.DictWriter(f, fieldnames=columns, extrasaction='ignore')
        w.writeheader()
        w.writerows(rows)

files = {
 'evolucion-evaluaciones.csv': ('resumen-historico-e0-e3/evolucion-evaluaciones.csv',
     ['evaluacion','instrumento','fecha_json','descubiertas','ejecutadas','superadas','fallidas','omitidas','porcentaje','duracion_json_segundos']),
 'evolucion-categorias.csv': ('resumen-historico-e0-e3/evolucion-categorias.csv',
     ['categoria','total','superadas_e0','superadas_e1','superadas_e2','superadas_e3','fallidas_e3']),
 'evolucion-causas-raiz.csv': ('resumen-historico-e0-e3/evolucion-causas-raiz.csv',
     ['id','problema','e0','e1','e2','e3','estado']),
 'evolucion-reglas-axe.csv': ('resumen-historico-e0-e3/evolucion-reglas-axe.csv',
     ['seccion','regla','sintetica','nodos_e0','nodos_e1','nodos_e2','nodos_e3','pruebas_e0','pruebas_e1','pruebas_e2','pruebas_e3']),
 'matriz-historica.csv': ('resumen-historico-e0-e3/matriz-historica.csv',
     ['id','archivo','nombre','categoria','pantalla','ruta','perfil','resolucion','tema','estado_interfaz',
      'resultado_e0','causas_e0','resultado_e1','causas_e1','resultado_e2','causas_e2','resultado_e3','causas_e3','conjunto','observacion']),
 'responsive-aules.csv': ('comparacion-e2-e3/responsive-aules.csv',
     ['id','perfil','resolucion','tema','resultado_e2','resultado_e3','locator','viewport','documento','diferencia','interpretacion']),
}
for name,(path,columns) in files.items():
    writecsv(name,readcsv(src/path),columns)
assert len(readcsv(out/'matriz-historica.csv')) == 352
assert len(readcsv(out/'responsive-aules.csv')) == 8
writecsv('mediciones-acceso.csv',historic['acceso_320'],
         ['evaluacion','tema','viewport','documento','diferencia'])
summary = {k:historic[k] for k in ('evaluaciones','transiciones','configuracion','causas','acceso_320','limitaciones')}
summary['violations_producto'] = [113,105,0,0]
summary['incomplete'] = {'color-contrast':[132,192,194,194], 'aria-prohibited-attr':[25,33,0,0]}
(out/'resumen-evaluaciones.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2)+'\n')

def graph(filename, title, description, labels, values, maximum):
    # Un valor numérico y una barra por fila; el texto transporta toda la información.
    height = 88 + len(labels)*42
    parts = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 {height}" role="img" aria-labelledby="t d">',
             f'<title id="t">{html.escape(title)}</title>',
             f'<desc id="d">{html.escape(description)}</desc>',
             f'<rect width="800" height="{height}" fill="#ffffff"/>',
             f'<text x="20" y="29" font-family="sans-serif" font-size="20" font-weight="bold" fill="#111111">{html.escape(title)}</text>']
    for i,(label,value) in enumerate(zip(labels,values)):
        y=55+i*42
        width=round(400*value/maximum) if maximum else 0
        parts += [f'<text x="20" y="{y+18}" font-family="sans-serif" font-size="15" fill="#111111">{html.escape(label)}</text>',
                  f'<rect x="290" y="{y}" width="{width}" height="22" fill="#153c67"/>',
                  f'<text x="{300+width}" y="{y+17}" font-family="sans-serif" font-size="15" font-weight="bold" fill="#111111">{value}</text>']
    parts.append('</svg>')
    (graphs/filename).write_text('\n'.join(parts)+'\n')

graph('superadas.svg','Pruebas superadas','E0 y E1 249; E2 344; E3 352. E3 usa R1.',
      ['E0 · R0','E1 · R0','E2 · producto · R0','E3 · instrumento · R1'],[249,249,344,352],352)
graph('fallidas.svg','Pruebas fallidas','E0 y E1 103; E2 8; E3 0.',
      ['E0 · R0','E1 · R0','E2 · R0','E3 · R1'],[103,103,8,0],103)
graph('infracciones.svg','Ocurrencias de infracciones del producto','Excluye el botón sintético.',
      ['E0','E1','E2','E3'],[113,105,0,0],113)
graph('incomplete.svg','Comprobaciones incompletas por regla','Contraste y ARIA son categorías separadas, no infracciones confirmadas.',
      ['E0 · contraste','E0 · ARIA','E1 · contraste','E1 · ARIA','E2 · contraste','E2 · ARIA','E3 · contraste','E3 · ARIA'],
      [132,25,192,33,194,0,194,0],194)
graph('categorias.svg','Pruebas superadas por categoría en E3','Cada categoría tiene todas sus pruebas superadas.',
      ['axe · 224/224','responsive · 104/104','navegación · 7/7','teclado y temas · 7/7','foco · 4/4','infraestructura · 6/6'],
      [224,104,7,7,4,6],224)
cause_labels=[]; cause_values=[]
for c in historic['causas']:
    for i in range(4):
        cause_labels.append(f"{c['id']} · E{i}")
        cause_values.append(c[f'e{i}'])
graph('causas.svg','Pruebas asociadas a causas raíz','Las asociaciones se solapan y no deben sumarse.',
      cause_labels,cause_values,89)
graph('reflow.svg','Reflow: representación esquemática','Viewport constante 320 píxeles; documento 372 antes y 320 después.',
      ['E0–E1 · viewport','E0–E1 · documento','E2–E3 · viewport','E2–E3 · documento'],
      [320,372,320,320],372)
print('Recursos generados: matriz 352, Aules 8, siete SVG.')
