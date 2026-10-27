# -*- coding: utf-8 -*-
"""
xml2kml.py
Genera etapa.kml (planimetría) a partir de etapaEsquema.xml usando XPath.
Colores: rojo = salida y meta, verde = puertos, azul = sprints, amarillo = puntos anónimos.
"""
import xml.etree.ElementTree as ET


class Kml:
    """Genera un archivo KML mediante plantillas."""

    # Colores KML en formato aabbggrr
    ESTILOS = {
        "rojo": "ff0000ff",
        "verde": "ff00ff00",
        "azul": "ffff0000",
        "amarillo": "ff00ffff",
    }

    def __init__(self, nombre):
        self.lineas = []
        self.lineas.append('<?xml version="1.0" encoding="UTF-8"?>')
        self.lineas.append('<kml xmlns="http://www.opengis.net/kml/2.2">')
        self.lineas.append("<Document>")
        self.lineas.append(f"<name>{nombre}</name>")
        for estilo, color in self.ESTILOS.items():
            self.lineas.append(f'<Style id="{estilo}">')
            self.lineas.append(f"<IconStyle><color>{color}</color><scale>1.1</scale>"
                               "<Icon><href>http://maps.google.com/mapfiles/kml/paddle/wht-blank.png</href></Icon></IconStyle>")
            self.lineas.append(f"<LineStyle><color>{color}</color><width>4</width></LineStyle>")
            self.lineas.append("</Style>")

    def addPunto(self, nombre, lon, lat, alt, estilo):
        self.lineas.append("<Placemark>")
        self.lineas.append(f"<name>{nombre}</name>")
        self.lineas.append(f"<styleUrl>#{estilo}</styleUrl>")
        self.lineas.append(f"<Point><coordinates>{lon},{lat},{alt}</coordinates></Point>")
        self.lineas.append("</Placemark>")

    def addLinea(self, nombre, coordenadas, estilo):
        self.lineas.append("<Placemark>")
        self.lineas.append(f"<name>{nombre}</name>")
        self.lineas.append(f"<styleUrl>#{estilo}</styleUrl>")
        self.lineas.append("<LineString><tessellate>1</tessellate><coordinates>")
        for lon, lat, alt in coordenadas:
            self.lineas.append(f"{lon},{lat},{alt}")
        self.lineas.append("</coordinates></LineString>")
        self.lineas.append("</Placemark>")

    def escribir(self, archivo):
        self.lineas.append("</Document>")
        self.lineas.append("</kml>")
        with open(archivo, "w", encoding="utf-8") as f:
            f.write("\n".join(self.lineas))


class Xml2Kml:
    """Lee etapaEsquema.xml con XPath y genera etapa.kml."""

    NS = {"u": "http://www.uniovi.es"}

    def __init__(self, entrada, salida):
        self.entrada = entrada
        self.salida = salida
        self.raiz = ET.parse(entrada).getroot()

    def coordenadas(self, elemento):
        """Devuelve (lon, lat, alt) de un elemento que contiene <coordenadas>."""
        lon = elemento.find("u:coordenadas/u:longitud_geo", self.NS).text
        lat = elemento.find("u:coordenadas/u:latitud", self.NS).text
        alt = elemento.find("u:coordenadas/u:altitud", self.NS).text
        return lon, lat, alt

    def distancia(self, elemento):
        return float(elemento.find("u:distancia", self.NS).text)

    def generar(self):
        nombre = self.raiz.find("u:nombre", self.NS).text
        kml = Kml(nombre)

        salida = self.raiz.find("u:salida", self.NS)
        meta = self.raiz.find("u:meta", self.NS)
        puertos = self.raiz.findall(".//u:hitos/u:puerto", self.NS)
        sprints = self.raiz.findall(".//u:hitos/u:sprint", self.NS)
        puntos = self.raiz.findall(".//u:puntos_anonimos/u:punto", self.NS)

        # Línea de la ruta: salida, puntos e hitos ordenados por distancia, meta
        intermedios = sorted(puntos + puertos + sprints, key=self.distancia)
        ruta = [self.coordenadas(salida)] + [self.coordenadas(e) for e in intermedios] + [self.coordenadas(meta)]
        kml.addLinea("Recorrido", ruta, "amarillo")

        # Puntos
        for e in puntos:
            kml.addPunto(f"km {self.distancia(e)}", *self.coordenadas(e), "amarillo")
        for e in sprints:
            kml.addPunto(e.find("u:nombre_hito", self.NS).text, *self.coordenadas(e), "azul")
        for e in puertos:
            kml.addPunto(e.find("u:nombre_hito", self.NS).text, *self.coordenadas(e), "verde")
        kml.addPunto("Salida: " + salida.find("u:lugar", self.NS).text, *self.coordenadas(salida), "rojo")
        kml.addPunto("Meta: " + meta.find("u:lugar", self.NS).text, *self.coordenadas(meta), "rojo")

        kml.escribir(self.salida)
        print(f"Generado {self.salida}: {len(puntos)} puntos, {len(puertos)} puertos, {len(sprints)} sprints")


if __name__ == "__main__":
    Xml2Kml("etapaEsquema.xml", "etapa.kml").generar()
