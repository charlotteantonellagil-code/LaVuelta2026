# 02030-SVG.py
# # -*- coding: utf-8 -*-
""""
Crea archivos SVG con rectángulos, círculos, líneas, polilíneas y texto

@version 1.0 18/Octubre/2024
@author: Juan Manuel Cueva Lovelle. Universidad de Oviedo
"""

import xml.etree.ElementTree as ET

class Svg(object):
    """
    Genera archivos SVG con rectángulos, círculos, líneas, polilíneas y texto
    @version 1.0 18/Octubre/2024
    @author: Juan Manuel Cueva Lovelle. Universidad de Oviedo
    """
    def __init__(self,viewBox="0 0 1000 500", width="640", height="320"):
        """
        Crea el elemento raíz, el espacio de nombres y la versión
        """
        self.raiz = ET.Element('svg', xmlns="http://www.w3.org/2000/svg", version="2.0",viewBox=viewBox,width=width,height=height)

    
    def addRect(self,x,y,width,height,fill, strokeWidth,stroke):
        """
        Añade un elemento rect
        """
        ET.SubElement(self.raiz,'rect',
                      x=x,
                      y=y,
                      width=width,
                      height=height,
                      fill=fill, 
                      strokeWidth=strokeWidth,
                      stroke=stroke)
        
    def addCircle(self,cx,cy,r,fill):
        """
        Añade un elemento circle
        """
        ET.SubElement(self.raiz,'circle',
                      cx=cx,
                      cy=cy,
                      r=r,
                      fill=fill)
        
    def addLine(self,x1,y1,x2,y2,stroke,strokeWith):
        """
        Añade un elemento line
        """
        ET.SubElement(self.raiz,'line',
                      x1=x1,
                      y1=y1,
                      x2=x2,
                      y2=y2,
                      stroke=stroke,
                      strokeWith=strokeWith)

    def addPolyline(self,points,stroke,strokeWith,fill):
        """
        Añade un elemento polyline
        """
        ET.SubElement(self.raiz,'polyline',
                      points=points,
                      stroke=stroke,
                      strokeWith=strokeWith,
                      fill=fill)
        
    def addText(self,texto,x,y,fontFamily,fontSize,style):
        """
        Añade un elemento texto
        """
        ET.SubElement(self.raiz,'text',
                      x=x,
                      y=y,
                      fontFamily=fontFamily,
                      fontSize=fontSize,
                      style=style).text=texto

    def escribir(self,nombreArchivoSVG):
        """ de
        Escribe el archivo SVG con declaración y codificación
        """
        arbol = ET.ElementTree(self.raiz)
        
        """
        Introduce indentacióon y saltos de línea
        para generar XML en modo texto
        """
        ET.indent(arbol)
        
        arbol.write(nombreArchivoSVG, 
                    encoding='utf-8', 
                    xml_declaration=True
                    )
    
    def ver(self):
        """
        Muestra el archivo SVG. Se utiliza para depurar
        """
        print("\nElemento raiz = ", self.raiz.tag)

        if self.raiz.text != None:
            print("Contenido = "    , self.raiz.text.strip('\n')) #strip() elimina los '\n' del string
        else:
            print("Contenido = "    , self.raiz.text)
        
        print("Atributos = "    , self.raiz.attrib)

        # Recorrido de los elementos del árbol
        for hijo in self.raiz.findall('.//'): # Expresión XPath
            print("\nElemento = " , hijo.tag)
            if hijo.text != None:
                print("Contenido = ", hijo.text.strip('\n')) #strip() elimina los '\n' del string
            else:
                print("Contenido = ", hijo.text)    
            print("Atributos = ", hijo.attrib)
def main():
    archivo_xml = 'etapaEsquema.xml'
    archivo_svg = 'altimetria.svg'
    ns = {'uni': 'http://www.uniovi.es'}

    try:
        arbol = ET.parse(archivo_xml)
    except IOError:
        print("Error: No se encuentra el archivo", archivo_xml)
        return
    except ET.ParseError:
        print("Error al procesar el XML:", archivo_xml)
        return

    raiz = arbol.getroot()
    
    # Longitud total
    longitud_total_elem = raiz.find('uni:longitud', ns)
    distancia_max_xml = float(longitud_total_elem.text) if longitud_total_elem is not None else 0.0

    puntos_etapa = []

    # Salida
    salida = raiz.find('uni:salida', ns)
    if salida is not None:
        ciudad = salida.find('uni:ciudad', ns).text
        alt = float(salida.find('uni:altitud', ns).text)
        puntos_etapa.append((0.0, alt, f"Salida: {ciudad}"))

    # Hitos
    for hito in raiz.findall('.//uni:hitos/uni:hito', ns):
        alt = float(hito.find('uni:altitud', ns).text)
        dist_elem = hito.find('uni:distancia', ns)
        dist = float(dist_elem.text) if dist_elem is not None else 0.0
        nombre_elem = hito.find('uni:nombre', ns)
        nombre = nombre_elem.text if nombre_elem is not None else None
        puntos_etapa.append((dist, alt, nombre))

    # Puntos anónimos
    for punto in raiz.findall('.//uni:puntos_anonimos/uni:punto', ns):
        nombre_elem = punto.find('uni:nombre', ns)
        nombre = nombre_elem.text if nombre_elem is not None else None
        alt = float(punto.find('uni:altitud', ns).text)
        dist_elem = punto.find('uni:distancia', ns)
        dist = float(dist_elem.text) if dist_elem is not None else 0.0
        puntos_etapa.append((dist, alt, nombre))

    # Meta
    meta = raiz.find('uni:meta', ns)
    if meta is not None:
        ciudad = meta.find('uni:ciudad', ns).text
        alt = float(meta.find('uni:altitud', ns).text)
        puntos_etapa.append((193, alt, f"Meta: {ciudad}"))

    # Ordenar puntos por distancia ascendente
    puntos_etapa.sort(key=lambda p: p[0])

    # Determinar la distancia máxima real para ajustar la escala
    distancia_max = max(p[0] for p in puntos_etapa) if puntos_etapa else 100.0
    if distancia_max_xml > distancia_max:
        distancia_max = distancia_max_xml

    # Configuración de lienzo
    ancho_canvas = 1000
    alto_canvas = 500
    margen_left = 60
    margen_right = 60
    margen_top = 60
    margen_bottom = 120

    ancho_grafica = ancho_canvas - margen_left - margen_right
    alto_grafica = alto_canvas - margen_top - margen_bottom

    altitud_max = max(p[1] for p in puntos_etapa) if puntos_etapa else 1000.0
    altitud_min = 0.0

    puntos_svg = []
    
    # Mapeo de coordenadas XML a SVG
    for dist, alt, nombre in puntos_etapa:
        x_svg = margen_left + (dist / distancia_max) * ancho_grafica
        y_svg = (alto_canvas - margen_bottom) - ((alt - altitud_min) / (altitud_max - altitud_min)) * alto_grafica
        puntos_svg.append((x_svg, y_svg, dist, alt, nombre))

    # Construcción adecuada del polígono de fondo (para que no sobresalga del eje)
    puntos_poligono_str = [f"{margen_left},{alto_canvas - margen_bottom}"]
    for x, y, _, _, _ in puntos_svg:
        puntos_poligono_str.append(f"{x:.2f},{y:.2f}")
    
    # Cierre vertical hacia el eje X al final del último punto
    if puntos_svg:
        puntos_poligono_str.append(f"{puntos_svg[-1][0]:.2f},{alto_canvas - margen_bottom}")

    nuevoSVG = Svg()

    # Fondo del canvas
    nuevoSVG.addRect(str(0), str(0), str(ancho_canvas), str(alto_canvas), "#f8f9fa", str(1), "#cccccc")

    # Título
    nombre_etapa = raiz.find('uni:nombre', ns)
    titulo = nombre_etapa.text if nombre_etapa is not None else "Perfil Altimétrico de la Etapa"
    nuevoSVG.addText(f"Perfil de la Etapa: {titulo}", str(margen_left), str(35), "sans-serif", str(18), "font-weight: bold; fill: #333;")

    # Ejes
    nuevoSVG.addLine(str(margen_left), str(alto_canvas - margen_bottom), str(margen_left + ancho_grafica), str(alto_canvas - margen_bottom), "#333333", str(2))
    nuevoSVG.addLine(str(margen_left), str(margen_top), str(margen_left), str(alto_canvas - margen_bottom), "#333333", str(2))

    # Polígono de relleno y línea del perfil
    y_base = alto_canvas - margen_bottom
    x_inicio = puntos_svg[0][0] if puntos_svg else margen_left
    x_fin = puntos_svg[-1][0] if puntos_svg else margen_left

    puntos_cerrados = [f"{x_inicio:.2f},{y_base:.2f}"]
    for x, y, _, _, _ in puntos_svg:
        puntos_cerrados.append(f"{x:.2f},{y:.2f}")
    puntos_cerrados.append(f"{x_fin:.2f},{y_base:.2f}")
    puntos_cerrados.append(f"{x_inicio:.2f},{y_base:.2f}")

    cadena_polilinea = " ".join(puntos_cerrados)
    nuevoSVG.addPolyline(cadena_polilinea, "red", str(3), "#ffb3b3")

    # Puntos, altitudes y nombres de localidades
    for x, y, dist, alt, nombre in puntos_svg:
        # Círculo en cada punto
        nuevoSVG.addCircle(str(round(x, 2)), str(round(y, 2)), str(4), "#cc0000")
        
        # Rotular nombre únicamente si existe (omite puntos anónimos)
        if nombre is not None:
            nuevoSVG.addText(f"{int(alt)}m", str(round(x - 10, 2)), str(round(y - 10, 2)), "sans-serif", str(9), "fill: #000; font-weight: bold;")
            nuevoSVG.addText(nombre, str(round(x - 4, 2)), str(alto_canvas - margen_bottom + 10), "sans-serif", str(10), "writing-mode: tb; glyph-orientation-vertical: 0; fill: #333;")

    nuevoSVG.ver()
    nuevoSVG.escribir(archivo_svg)
    print(f"\nCreado el archivo: {archivo_svg}")


if __name__ == "__main__":
    main()