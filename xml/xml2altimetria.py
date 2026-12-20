# -*- coding: utf-8 -*-
"""
xml2altimetria.py
Genera altimetria.svg (perfil altimétrico) a partir de etapaEsquema.xml usando XPath.
"""
import xml.etree.ElementTree as ET


class Svg:
    """Genera un archivo SVG mediante plantillas."""

    def __init__(self, ancho, alto):
        self.lineas = []
        self.lineas.append('<?xml version="1.0" encoding="UTF-8"?>')
        self.lineas.append(f'<svg xmlns="http://www.w3.org/2000/svg" version="1.1" '
                           f'width="{ancho}" height="{alto}" viewBox="0 0 {ancho} {alto}">')
        self.lineas.append(f'<rect x="0" y="0" width="{ancho}" height="{alto}" fill="white" />')

    def addPolilinea(self, puntos, relleno, borde, grosor):
        texto = " ".join(f"{x:.1f},{y:.1f}" for x, y in puntos)
        self.lineas.append(f'<polyline points="{texto}" fill="{relleno}" stroke="{borde}" stroke-width="{grosor}" />')

    def addLinea(self, x1, y1, x2, y2, color, grosor, discontinua=False):
        trazo = ' stroke-dasharray="4,4"' if discontinua else ""
        self.lineas.append(f'<line x1="{x1:.1f}" y1="{y1:.1f}" x2="{x2:.1f}" y2="{y2:.1f}" '
                           f'stroke="{color}" stroke-width="{grosor}"{trazo} />')

    def addTexto(self, texto, x, y, tamano=12, color="black", ancla="start", negrita=False):
        peso = ' font-weight="bold"' if negrita else ""
        self.lineas.append(f'<text x="{x:.1f}" y="{y:.1f}" font-family="Verdana, sans-serif" font-size="{tamano}" '
                           f'fill="{color}" text-anchor="{ancla}"{peso}>{texto}</text>')

    def addTextoVertical(self, texto, x, y, tamano=11, color="black"):
        self.lineas.append(f'<text x="{x:.1f}" y="{y:.1f}" font-family="Verdana, sans-serif" font-size="{tamano}" '
                           f'fill="{color}" transform="rotate(-90 {x:.1f} {y:.1f})">{texto}</text>')

    def addCirculo(self, x, y, r, color):
        self.lineas.append(f'<circle cx="{x:.1f}" cy="{y:.1f}" r="{r}" fill="{color}" stroke="black" stroke-width="1" />')

    def escribir(self, archivo):
        self.lineas.append("</svg>")
        with open(archivo, "w", encoding="utf-8") as f:
            f.write("\n".join(self.lineas))


class Xml2Altimetria:
    """Lee etapaEsquema.xml con XPath y genera el perfil altimétrico en SVG."""

    NS = {"u": "http://www.uniovi.es"}

    # Dimensiones del dibujo (píxeles)
    ANCHO, ALTO = 1200, 650
    IZQ, DER, ARRIBA, ABAJO = 80, 40, 170, 70

    def __init__(self, entrada, salida):
        self.salida = salida
        self.raiz = ET.parse(entrada).getroot()

    def altitud(self, elemento):
        return float(elemento.find("u:coordenadas/u:altitud", self.NS).text)

    def distancia(self, elemento):
        return float(elemento.find("u:distancia", self.NS).text)

    def leerDatos(self):
        """Obtiene con XPath la lista ordenada de (km, altitud) y los hitos."""
        salida = self.raiz.find("u:salida", self.NS)
        meta = self.raiz.find("u:meta", self.NS)
        self.longitud = float(self.raiz.find("u:longitud", self.NS).text)
        self.nombre = self.raiz.find("u:nombre", self.NS).text
        self.numero = self.raiz.find("u:numero", self.NS).text
        self.lugarSalida = salida.find("u:lugar", self.NS).text
        self.lugarMeta = meta.find("u:lugar", self.NS).text

        puntos = self.raiz.findall(".//u:puntos_anonimos/u:punto", self.NS)
        self.puertos = self.raiz.findall(".//u:hitos/u:puerto", self.NS)
        self.sprints = self.raiz.findall(".//u:hitos/u:sprint", self.NS)

        intermedios = sorted(puntos + self.puertos + self.sprints, key=self.distancia)
        self.perfil = ([(0.0, self.altitud(salida))]
                       + [(self.distancia(e), self.altitud(e)) for e in intermedios]
                       + [(self.longitud, self.altitud(meta))])

        altitudes = [a for _, a in self.perfil]
        self.altMin = 0
        self.altMax = (int(max(altitudes)) // 250 + 1) * 250

    def x(self, km):
        return self.IZQ + km / self.longitud * (self.ANCHO - self.IZQ - self.DER)

    def y(self, alt):
        return self.ALTO - self.ABAJO - (alt - self.altMin) / (self.altMax - self.altMin) * (self.ALTO - self.ARRIBA - self.ABAJO)

    def dibujar(self):
        svg = Svg(self.ANCHO, self.ALTO)
        base = self.y(self.altMin)

        # Título
        svg.addTexto(f"Etapa {self.numero}: {self.nombre} ({self.longitud} km)", self.ANCHO / 2, 30,
                     tamano=20, ancla="middle", negrita=True)

        # Escala vertical: líneas horizontales cada 250 m
        for alt in range(self.altMin, self.altMax + 1, 250):
            svg.addLinea(self.IZQ, self.y(alt), self.ANCHO - self.DER, self.y(alt), "#bbbbbb", 1, discontinua=True)
            svg.addTexto(f"{alt} m", self.IZQ - 8, self.y(alt) + 4, tamano=11, ancla="end")

        # Perfil: polilínea cerrada por abajo para dar efecto de suelo
        puntos = [(self.x(km), self.y(alt)) for km, alt in self.perfil]
        cerrada = [(self.x(0), base)] + puntos + [(self.x(self.longitud), base), (self.x(0), base)]
        svg.addPolilinea(cerrada, "#f2c94c", "#8a5a00", 2)

        # Escala horizontal: marcas cada 10 km
        svg.addLinea(self.IZQ, base, self.ANCHO - self.DER, base, "black", 1.5)
        for km in range(0, int(self.longitud) + 1, 10):
            svg.addLinea(self.x(km), base, self.x(km), base + 6, "black", 1)
            svg.addTexto(str(km), self.x(km), base + 20, tamano=11, ancla="middle")
        svg.addTexto("km", self.ANCHO - self.DER, base + 40, tamano=12, ancla="end")

        # Salida (texto vertical) y meta (texto horizontal a la izquierda, para que no se salga)
        altSalida, altMeta = self.perfil[0][1], self.perfil[-1][1]
        svg.addCirculo(self.x(0), self.y(altSalida), 5, "red")
        svg.addTextoVertical(f"Salida: {self.lugarSalida} ({altSalida:.0f} m)", self.x(0) + 4, self.y(altSalida) - 10, color="red")
        svg.addCirculo(self.x(self.longitud), self.y(altMeta), 5, "red")
        svg.addTexto(f"Meta: {self.lugarMeta} ({self.longitud:g} km, {altMeta:.0f} m)",
                     self.x(self.longitud) - 10, self.y(altMeta) - 60, tamano=12, color="red", ancla="end")

        # Puertos (verde) y sprints (azul) con texto vertical
        for elementos, color in ((self.puertos, "green"), (self.sprints, "blue")):
            for e in elementos:
                km, alt = self.distancia(e), self.altitud(e)
                if km >= self.longitud:
                    continue  # la meta ya está rotulada
                nombre = e.find("u:nombre_hito", self.NS).text
                svg.addLinea(self.x(km), self.y(alt), self.x(km), self.y(alt) - 12, color, 1)
                svg.addCirculo(self.x(km), self.y(alt), 5, color)
                svg.addTextoVertical(f"{nombre} ({km:g} km)", self.x(km) + 4, self.y(alt) - 14, color=color)

        svg.escribir(self.salida)
        print(f"Generado {self.salida} con {len(self.perfil)} puntos de perfil")

    def generar(self):
        self.leerDatos()
        self.dibujar()


if __name__ == "__main__":
    Xml2Altimetria("etapaEsquema.xml", "altimetria.svg").generar()
