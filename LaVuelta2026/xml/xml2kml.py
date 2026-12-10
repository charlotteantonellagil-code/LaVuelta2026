# -*- coding: utf-8 -*-
"""
Genera archivos KML con puntos coloreados y línea de recorrido a partir de etapaEsquema.xml
"""

import xml.etree.ElementTree as ET


class Kml(object):
    """
    Genera y procesa archivos KML con puntos y líneas
    """

    COLORES_TIPO = {
        "salida": "ff0000ff",   # Rojo
        "meta": "ff0000ff",     # Rojo
        "puerto": "ff00ff00",   # Verde
        "sprint": "ffff0000",   # Azul
        "anonimo": "ff00ffff",  # Amarillo
        "hito": "ff00ff00",     # Por defecto verde si no se especifica tipo
    }

    def __init__(self):
        self.raiz = ET.Element("kml", xmlns="http://www.opengis.net/kml/2.2")
        self.doc = ET.SubElement(self.raiz, "Document")
        self.ns = {"uni": "http://www.uniovi.es"}

    def _color_para_tipo(self, tipo):
        return self.COLORES_TIPO.get(tipo, "ff00ff00")

    def addPlacemark(self, nombre, descripcion, long, lat, alt, modoAltitud, color="ff0000ff"):
        """
        Añade un elemento <Placemark> con punto <Point> y estilo de color de icono
        """
        pm = ET.SubElement(self.doc, "Placemark")
        ET.SubElement(pm, "name").text = nombre
        ET.SubElement(pm, "description").text = descripcion

        estilo = ET.SubElement(pm, "Style")
        icon_style = ET.SubElement(estilo, "IconStyle")
        ET.SubElement(icon_style, "color").text = color

        punto = ET.SubElement(pm, "Point")
        ET.SubElement(punto, "coordinates").text = f"{long},{lat},{alt}"
        ET.SubElement(punto, "altitudeMode").text = modoAltitud

    def addLineString(self, nombre, extrude, tesela, listaCoordenadas, modoAltitud, color, ancho):
        """
        Añade un elemento <Placemark> con línea <LineString>
        """
        pm = ET.SubElement(self.doc, "Placemark")
        ET.SubElement(pm, "name").text = nombre

        ls = ET.SubElement(pm, "LineString")
        ET.SubElement(ls, "extrude").text = extrude
        ET.SubElement(ls, "tessellation").text = tesela
        ET.SubElement(ls, "coordinates").text = listaCoordenadas
        ET.SubElement(ls, "altitudeMode").text = modoAltitud

        estilo = ET.SubElement(pm, "Style")
        linea = ET.SubElement(estilo, "LineStyle")
        ET.SubElement(linea, "color").text = color
        ET.SubElement(linea, "width").text = ancho

    def _clasificar_hito(self, hito_elem, nombre):
        # Revisa si existe un atributo o subelemento de tipo/categoría
        tipo_raw = (hito_elem.attrib.get("tipo") or "").lower()
        if not tipo_raw:
            tipo_elem = hito_elem.find("uni:tipo", self.ns)
            if tipo_elem is not None and tipo_elem.text:
                tipo_raw = tipo_elem.text.strip().lower()

        if "sprint" in tipo_raw or "sprint" in nombre.lower():
            return "sprint"
        if "puerto" in tipo_raw or "alto" in nombre.lower() or "puerto" in nombre.lower():
            return "puerto"
        return "hito"

    def generar_desde_xml(self, archivo_xml, max_anonimos=30):
        """
        Lee etapaEsquema.xml, extrae los puntos mediante XPath y construye el KML
        """
        arbol = ET.parse(archivo_xml)
        raiz = arbol.getroot()

        puntos = []

        # Salida (XPath)
        salida = raiz.find("./uni:salida", self.ns)
        punto_salida = None
        if salida is not None:
            ciudad = salida.find("./uni:ciudad", self.ns).text.strip()
            lon = salida.find("./uni:longitud", self.ns).text.strip()
            lat = salida.find("./uni:latitud", self.ns).text.strip()
            alt = salida.find("./uni:altitud", self.ns).text.strip()
            punto_salida = (0.0, lon, lat, alt, f"Salida: {ciudad}", "salida")

        # Intermedios: hitos y puntos anónimos ordenados por distancia
        intermedios = []
        for hito in raiz.findall(".//uni:hitos/uni:hito", self.ns):
            lon = hito.find("./uni:longitud", self.ns).text.strip()
            lat = hito.find("./uni:latitud", self.ns).text.strip()
            alt = hito.find("./uni:altitud", self.ns).text.strip()
            dist_elem = hito.find("./uni:distancia", self.ns)
            dist = float(dist_elem.text.strip()) if dist_elem is not None and dist_elem.text else 0.0
            nombre_elem = hito.find("./uni:nombre", self.ns)
            nombre = (
                nombre_elem.text.strip()
                if (nombre_elem is not None and nombre_elem.text and nombre_elem.text.strip())
                else "Hito"
            )
            tipo = self._clasificar_hito(hito, nombre)
            intermedios.append((dist, lon, lat, alt, nombre, tipo))

        anonimos_elems = raiz.findall(".//uni:puntos_anonimos/uni:punto", self.ns)[:max_anonimos]
        for idx, punto in enumerate(anonimos_elems, start=1):
            lon = punto.find("./uni:longitud", self.ns).text.strip()
            lat = punto.find("./uni:latitud", self.ns).text.strip()
            alt = punto.find("./uni:altitud", self.ns).text.strip()
            dist_elem = punto.find("./uni:distancia", self.ns)
            dist = float(dist_elem.text.strip()) if dist_elem is not None and dist_elem.text else 0.0
            nombre_elem = punto.find("./uni:nombre", self.ns)
            nombre = (
                nombre_elem.text.strip()
                if (nombre_elem is not None and nombre_elem.text and nombre_elem.text.strip())
                else f"Punto anónimo {idx}"
            )
            intermedios.append((dist, lon, lat, alt, nombre, "anonimo"))

        intermedios.sort(key=lambda p: p[0])

        puntos = []
        if punto_salida is not None:
            puntos.append(punto_salida)
        puntos.extend(intermedios)

        # Meta siempre al final
        meta = raiz.find("./uni:meta", self.ns)
        if meta is not None:
            ciudad = meta.find("./uni:ciudad", self.ns).text.strip()
            lon = meta.find("./uni:longitud", self.ns).text.strip()
            lat = meta.find("./uni:latitud", self.ns).text.strip()
            alt = meta.find("./uni:altitud", self.ns).text.strip()
            long_elem = raiz.find("./uni:longitud", self.ns)
            dist_xml = float(long_elem.text.strip()) if long_elem is not None and long_elem.text else 0.0
            max_dist_actual = max([p[0] for p in puntos] + [0.0])
            dist_meta = max(dist_xml, max_dist_actual)
            puntos.append((dist_meta, lon, lat, alt, f"Meta: {ciudad}", "meta"))

        puntos.sort(key=lambda p: p[0])

        coordenadas_ruta = []
        for dist, lon, lat, alt, nombre, tipo in puntos:
            color_punto = self._color_para_tipo(tipo)
            desc = f"Tipo: {tipo} | Distancia: {dist} km"
            self.addPlacemark(nombre, desc, lon, lat, alt, "relativeToGround", color_punto)
            coordenadas_ruta.append(f"{lon},{lat},{alt}")

        if coordenadas_ruta:
            self.addLineString(
                "Recorrido de la Etapa",
                "1",
                "1",
                "\n".join(coordenadas_ruta),
                "relativeToGround",
                "ff0000ff",
                "5",
            )

    def escribir(self, nombreArchivoKML):
        arbol = ET.ElementTree(self.raiz)
        ET.indent(arbol)
        arbol.write(nombreArchivoKML, encoding="utf-8", xml_declaration=True)


if __name__ == "__main__":
    archivo_xml = "etapaEsquema.xml"
    archivo_kml = "etapa.kml"

    try:
        kml = Kml()
        kml.generar_desde_xml(archivo_xml, max_anonimos=30)
        kml.escribir(archivo_kml)
        print(f"Creado el archivo KML: {archivo_kml}")
    except IOError:
        print("Error: No se encuentra el archivo", archivo_xml)
    except ET.ParseError:
        print("Error al procesar el XML:", archivo_xml)