import Konva from 'konva';

/**
 * Editor táctil del plano del evento (Displaysur).
 *
 * Toda la interacción con Konva vive en variables de closure para que Alpine
 * solo rastree el estado serializable (escenario + elementos). El estado es la
 * única fuente de verdad: cualquier cambio en `estado` reconcilia los nodos de
 * Konva mediante `sincronizar()`.
 */

const MAX_ELEMENTOS = 300;

const ETIQUETAS = {
    escenario: 'Escenario',
    pantalla: 'Pantalla LED',
    tv: 'TV / monitor',
    parlante: 'Parlante',
    microfono: 'Micrófono',
    cabina: 'Cabina',
    mesa: 'Mesa',
    silla: 'Silla',
    zona: 'Zona',
    etiqueta: 'Etiqueta',
};

const COLORES = {
    escenario: '#0c192b',
    pantalla: '#12243b',
    tv: '#1b3350',
    parlante: '#12243b',
    microfono: '#1b3350',
    cabina: '#12243b',
    mesa: '#b08a5a',
    silla: '#64748b',
    zona: '#0ea5e9',
    etiqueta: '#0c192b',
};

const DIMENSIONES = {
    escenario: { ancho: 640, alto: 160 },
    pantalla: { ancho: 220, alto: 70 },
    tv: { ancho: 110, alto: 70 },
    parlante: { ancho: 56, alto: 86 },
    microfono: { ancho: 52, alto: 68 },
    cabina: { ancho: 170, alto: 120 },
    mesa: { ancho: 130, alto: 78 },
    silla: { ancho: 46, alto: 46 },
    zona: { ancho: 260, alto: 150 },
    etiqueta: { ancho: 220, alto: 44 },
};

/* --------------------------------------------------------------------------
 * Utilidades numéricas y de color
 * ------------------------------------------------------------------------ */

function limitar(valor, minimo, maximo) {
    return Math.min(maximo, Math.max(minimo, valor));
}

function redondear(valor) {
    return Math.round((Number(valor) || 0) * 100) / 100;
}

function normalizarAngulo(grados) {
    let angulo = Number(grados) || 0;
    while (angulo > 180) angulo -= 360;
    while (angulo < -180) angulo += 360;
    return redondear(angulo);
}

function esHex(valor) {
    return /^#[0-9a-fA-F]{6}$/.test(String(valor ?? ''));
}

function aHexRgb(hex) {
    const limpio = String(hex).replace('#', '');
    return {
        r: parseInt(limpio.slice(0, 2), 16),
        g: parseInt(limpio.slice(2, 4), 16),
        b: parseInt(limpio.slice(4, 6), 16),
    };
}

function aHex({ r, g, b }) {
    const canal = (valor) => limitar(Math.round(valor), 0, 255).toString(16).padStart(2, '0');
    return `#${canal(r)}${canal(g)}${canal(b)}`;
}

function aclarar(hex, monto) {
    const { r, g, b } = aHexRgb(hex);
    return aHex({
        r: r + (255 - r) * monto,
        g: g + (255 - g) * monto,
        b: b + (255 - b) * monto,
    });
}

function oscurecer(hex, monto) {
    const { r, g, b } = aHexRgb(hex);
    return aHex({ r: r * (1 - monto), g: g * (1 - monto), b: b * (1 - monto) });
}

function colorTexto(hex) {
    const { r, g, b } = aHexRgb(hex);
    return 0.299 * r + 0.587 * g + 0.114 * b > 150 ? '#0c192b' : '#ffffff';
}

function fechaHoraArgentina() {
    try {
        return new Intl.DateTimeFormat('es-AR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'America/Argentina/Buenos_Aires',
        }).format(new Date());
    } catch (error) {
        return new Date().toLocaleString('es-AR');
    }
}

/* --------------------------------------------------------------------------
 * Dibujo de elementos
 * ------------------------------------------------------------------------ */

function agregarForma(grupo, tipo, opciones) {
    const props = { ...opciones, listening: false };
    let nodo;

    if (tipo === 'circle') {
        nodo = new Konva.Circle(props);
    } else if (tipo === 'line') {
        nodo = new Konva.Line(props);
    } else if (tipo === 'ellipse') {
        nodo = new Konva.Ellipse(props);
    } else {
        nodo = new Konva.Rect(props);
    }

    grupo.add(nodo);
    return nodo;
}

function agregarTexto(grupo, texto, x, y, ancho, alto, opciones = {}) {
    if (!texto || ancho <= 4 || alto <= 4) {
        return null;
    }

    const nodo = new Konva.Text({
        text: texto,
        x,
        y,
        width: ancho,
        height: alto,
        align: opciones.align || 'center',
        verticalAlign: opciones.verticalAlign || 'middle',
        fontSize: opciones.fontSize || 14,
        fontFamily: "'Instrument Sans', 'Segoe UI', sans-serif",
        fontStyle: opciones.fontStyle || 'normal',
        fill: opciones.fill || '#ffffff',
        ellipsis: true,
        wrap: opciones.wrap || 'none',
        letterSpacing: opciones.letterSpacing || 0,
        opacity: opciones.opacity ?? 1,
        listening: false,
    });

    grupo.add(nodo);
    return nodo;
}

/**
 * Dibuja el cuerpo visual de un elemento dentro de su grupo (coordenadas
 * locales 0..ancho, 0..alto). Todos los hijos visuales son `listening: false`;
 * el único hijo que recibe eventos es el rectángulo de hit transparente.
 */
function dibujarVisual(grupo, el) {
    const w = Math.max(10, Number(el.ancho) || 10);
    const h = Math.max(10, Number(el.alto) || 10);
    const c = esHex(el.color) ? el.color : '#12243b';
    const claro = aclarar(c, 0.24);
    const oscuro = oscurecer(c, 0.28);
    const texto = colorTexto(c);
    const nombre = (el.nombre || ETIQUETAS[el.tipo] || '').trim();
    const base = Math.min(w, h);

    switch (el.tipo) {
        case 'escenario': {
            const barra = Math.min(12, h * 0.1);
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: c, cornerRadius: 10, stroke: claro, strokeWidth: 2 });
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: barra, fill: '#ef5a24', cornerRadius: [10, 10, 0, 0] });
            agregarForma(grupo, 'rect', { x: 12, y: h - 14, width: Math.max(4, w - 24), height: 4, fill: claro, opacity: 0.45, cornerRadius: 2 });
            agregarTexto(grupo, nombre, 10, barra, w - 20, Math.max(4, h - barra - 14), {
                fontSize: Math.min(28, Math.max(11, Math.min(h * 0.3, w * 0.14))),
                fontStyle: 'bold',
                fill: '#ffffff',
            });
            break;
        }

        case 'pantalla': {
            const inset = Math.min(7, w * 0.06, h * 0.12);
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: oscuro, cornerRadius: 6, stroke: claro, strokeWidth: 2 });
            agregarForma(grupo, 'rect', { x: inset, y: inset, width: w - inset * 2, height: h - inset * 2, fill: c, cornerRadius: 3, stroke: claro, strokeWidth: 1 });
            for (let i = 1; i < 4; i += 1) {
                const x = inset + ((w - inset * 2) * i) / 4;
                agregarForma(grupo, 'line', { points: [x, inset, x, h - inset], stroke: claro, strokeWidth: 1, opacity: 0.35 });
            }
            agregarForma(grupo, 'rect', { x: inset, y: inset, width: w - inset * 2, height: Math.max(2, (h - inset * 2) * 0.18), fill: '#ffffff', opacity: 0.08 });
            agregarTexto(grupo, nombre, inset + 4, inset + 2, w - inset * 2 - 8, h - inset * 2 - 4, {
                fontSize: Math.min(20, Math.max(10, Math.min(h * 0.28, w * 0.12))),
                fontStyle: 'bold',
                fill: '#ffffff',
            });
            break;
        }

        case 'tv': {
            const pie = Math.max(6, h * 0.16);
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: oscuro, cornerRadius: 6, stroke: claro, strokeWidth: 1.5 });
            agregarForma(grupo, 'rect', { x: 6, y: 6, width: Math.max(4, w - 12), height: Math.max(4, h - 12 - pie), fill: c, cornerRadius: 3, stroke: claro, strokeWidth: 1 });
            agregarForma(grupo, 'rect', { x: w * 0.4, y: h - pie - 1, width: w * 0.2, height: pie * 0.55, fill: claro, opacity: 0.7 });
            agregarForma(grupo, 'rect', { x: w * 0.24, y: h - pie * 0.55 - 2, width: w * 0.52, height: Math.max(3, pie * 0.3), fill: claro, cornerRadius: 2, opacity: 0.9 });
            agregarTexto(grupo, nombre, 10, 8, w - 20, Math.max(6, h - 12 - pie - 4), {
                fontSize: Math.min(16, Math.max(9, Math.min((h - 12 - pie) * 0.42, w * 0.14))),
                fontStyle: 'bold',
                fill: '#ffffff',
            });
            break;
        }

        case 'parlante': {
            const cx = w / 2;
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: c, cornerRadius: Math.min(10, base * 0.12), stroke: claro, strokeWidth: 1.5 });
            agregarForma(grupo, 'circle', { x: cx, y: h * 0.24, radius: base * 0.1, fill: oscuro, stroke: claro, strokeWidth: 1.2 });
            agregarForma(grupo, 'circle', { x: cx, y: h * 0.56, radius: base * 0.19, fill: oscuro, stroke: claro, strokeWidth: 1.5 });
            agregarForma(grupo, 'circle', { x: cx, y: h * 0.56, radius: base * 0.07, fill: claro, opacity: 0.85 });
            agregarTexto(grupo, nombre, 3, h * 0.76, w - 6, h * 0.22, {
                fontSize: Math.max(8, Math.min(11, h * 0.13)),
                fill: '#ffffff',
            });
            break;
        }

        case 'microfono': {
            const cx = w / 2;
            const r = base;
            const grosor = Math.max(1.5, r * 0.04);
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: c, cornerRadius: Math.min(10, base * 0.2), stroke: claro, strokeWidth: 1.5 });
            agregarForma(grupo, 'rect', { x: cx - r * 0.12, y: h * 0.1, width: r * 0.24, height: h * 0.32, fill: claro, cornerRadius: r * 0.12 });
            agregarForma(grupo, 'line', {
                points: [cx - r * 0.2, h * 0.36, cx - r * 0.2, h * 0.46, cx, h * 0.55, cx + r * 0.2, h * 0.46, cx + r * 0.2, h * 0.36],
                stroke: claro,
                strokeWidth: grosor,
                tension: 0.25,
                lineCap: 'round',
                lineJoin: 'round',
            });
            agregarForma(grupo, 'line', { points: [cx, h * 0.55, cx, h * 0.74], stroke: claro, strokeWidth: grosor, lineCap: 'round' });
            agregarForma(grupo, 'rect', { x: cx - r * 0.16, y: h * 0.74, width: r * 0.32, height: Math.max(2, r * 0.05), fill: claro, cornerRadius: 2 });
            if (h >= 62) {
                agregarTexto(grupo, nombre, 3, h * 0.81, w - 6, h * 0.17, {
                    fontSize: 9,
                    fill: '#ffffff',
                });
            }
            break;
        }

        case 'cabina': {
            const techo = Math.max(6, h * 0.1);
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: c, cornerRadius: 8, stroke: claro, strokeWidth: 1.5 });
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: techo, fill: '#ef5a24', cornerRadius: [8, 8, 0, 0] });
            const vx = w * 0.12;
            const vy = techo + h * 0.08;
            const vw = w - vx * 2;
            const vh = h * 0.36;
            agregarForma(grupo, 'rect', { x: vx, y: vy, width: vw, height: vh, fill: '#ffffff', opacity: 0.14, cornerRadius: 4, stroke: claro, strokeWidth: 1 });
            agregarForma(grupo, 'line', { points: [vx + vw / 2, vy, vx + vw / 2, vy + vh], stroke: claro, strokeWidth: 1, opacity: 0.6 });
            agregarTexto(grupo, nombre, 6, vy + vh + 4, w - 12, Math.max(8, h - (vy + vh + 4) - 6), {
                fontSize: Math.min(16, Math.max(10, Math.min(h * 0.16, w * 0.11))),
                fontStyle: 'bold',
                fill: '#ffffff',
            });
            break;
        }

        case 'mesa': {
            const radio = Math.min(h * 0.48, w * 0.48, 40);
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: c, cornerRadius: radio, stroke: claro, strokeWidth: 2 });
            agregarForma(grupo, 'rect', {
                x: Math.min(10, w * 0.1),
                y: Math.min(8, h * 0.18),
                width: Math.max(4, w - Math.min(20, w * 0.2)),
                height: Math.max(4, h * 0.64),
                fill: '#ffffff',
                opacity: 0.08,
                cornerRadius: radio,
            });
            agregarTexto(grupo, nombre, 8, 4, w - 16, h - 8, {
                fontSize: Math.min(18, Math.max(10, Math.min(h * 0.32, w * 0.2))),
                fontStyle: 'bold',
                fill: texto,
            });
            break;
        }

        case 'silla': {
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: c, cornerRadius: Math.min(10, w * 0.2), stroke: claro, strokeWidth: 1.5 });
            agregarForma(grupo, 'rect', { x: w * 0.14, y: h * 0.1, width: w * 0.72, height: h * 0.2, fill: oscuro, cornerRadius: Math.min(6, h * 0.08), opacity: 0.7 });
            agregarTexto(grupo, nombre, 3, h * 0.34, w - 6, h * 0.56, {
                fontSize: Math.max(8, Math.min(13, Math.min(h * 0.3, w * 0.24))),
                fontStyle: 'bold',
                fill: texto,
            });
            break;
        }

        case 'zona': {
            agregarForma(grupo, 'rect', { x: 0, y: 0, width: w, height: h, fill: c, opacity: 0.16, cornerRadius: 10 });
            agregarForma(grupo, 'rect', { x: 1, y: 1, width: w - 2, height: h - 2, stroke: c, strokeWidth: 2, dash: [9, 6], cornerRadius: 10, opacity: 0.95 });
            agregarTexto(grupo, nombre.toUpperCase(), 12, 10, w - 24, h - 20, {
                align: 'left',
                verticalAlign: 'top',
                wrap: 'word',
                fontSize: Math.min(18, Math.max(10, Math.min(h * 0.18, w * 0.09))),
                fontStyle: 'bold',
                fill: '#0c192b',
                letterSpacing: 0.4,
            });
            break;
        }

        case 'etiqueta':
        default: {
            agregarTexto(grupo, nombre, 0, 0, w, h, {
                fontSize: Math.min(24, Math.max(10, Math.min(h * 0.45, w * 0.2))),
                fontStyle: 'bold',
                fill: c,
                letterSpacing: 0.6,
            });
            break;
        }
    }
}

function firmaElemento(el) {
    return [el.tipo, el.nombre, el.ancho, el.alto, el.color].join('|');
}

/**
 * Crea el grupo Konva de un elemento. El origen local (0,0) es la esquina
 * superior izquierda sin rotar; el grupo se posiciona por su centro usando
 * offset = (ancho/2, alto/2), de modo que la rotación y el escalado del
 * Transformer ocurren alrededor del centro.
 */
function crearGrupo(el, opciones = {}) {
    const ancho = Math.max(10, Number(el.ancho) || 10);
    const alto = Math.max(10, Number(el.alto) || 10);

    const grupo = new Konva.Group({
        id: String(el.id),
        name: 'elemento',
        x: Number(el.x) + ancho / 2,
        y: Number(el.y) + alto / 2,
        offsetX: ancho / 2,
        offsetY: alto / 2,
        width: ancho,
        height: alto,
        rotation: Number(el.rotacion) || 0,
        draggable: Boolean(opciones.draggable),
    });

    grupo.setAttr('firma', firmaElemento(el));

    if (opciones.conHit !== false) {
        grupo.add(new Konva.Rect({
            name: 'hit',
            x: 0,
            y: 0,
            width: ancho,
            height: alto,
            fill: 'rgba(0,0,0,0)',
            listening: true,
        }));
    }

    dibujarVisual(grupo, el);

    if (opciones.conHit === false) {
        grupo.listening(false);
    }

    return grupo;
}

/* --------------------------------------------------------------------------
 * Fondo del escenario y grilla
 * ------------------------------------------------------------------------ */

function dibujarFondoEnCapa(capa, escenario, zoom = 1) {
    capa.destroyChildren();

    const ancho = Math.max(800, Number(escenario.ancho) || 1600);
    const alto = Math.max(500, Number(escenario.alto) || 1000);
    const fondo = esHex(escenario.fondo) ? escenario.fondo : '#fbfaf7';
    const grilla = limitar(Math.round(Number(escenario.grilla) || 20), 5, 100);
    const inv = 1 / (zoom || 1);

    capa.add(new Konva.Rect({
        name: 'fondo-plano',
        x: 0,
        y: 0,
        width: ancho,
        height: alto,
        fill: fondo,
        stroke: '#cfc6b5',
        strokeWidth: 2 * inv,
        listening: true,
    }));

    capa.add(new Konva.Shape({
        name: 'grilla-plano',
        listening: false,
        sceneFunc: (ctx) => {
            ctx.beginPath();
            for (let x = grilla; x < ancho; x += grilla) {
                ctx.moveTo(x, 0);
                ctx.lineTo(x, alto);
            }
            for (let y = grilla; y < alto; y += grilla) {
                ctx.moveTo(0, y);
                ctx.lineTo(ancho, y);
            }
            ctx.strokeStyle = 'rgba(12, 25, 43, 0.055)';
            ctx.lineWidth = 1 * inv;
            ctx.stroke();

            // Ejes centrales del escenario como referencia de alineación.
            ctx.beginPath();
            ctx.moveTo(ancho / 2, 0);
            ctx.lineTo(ancho / 2, alto);
            ctx.moveTo(0, alto / 2);
            ctx.lineTo(ancho, alto / 2);
            ctx.strokeStyle = 'rgba(12, 25, 43, 0.11)';
            ctx.lineWidth = 1.2 * inv;
            ctx.stroke();
        },
    }));
}

function construirEscena(capa, escenario, elementos) {
    dibujarFondoEnCapa(capa, escenario, 1);

    for (const el of elementos) {
        capa.add(crearGrupo(el, { draggable: false, conHit: false }));
    }
}

/* --------------------------------------------------------------------------
 * Hoja de exportación / impresión (marca Displaysur + plano + pie)
 * ------------------------------------------------------------------------ */

function rectRedondeado(ctx, x, y, ancho, alto, radio, color) {
    const r = Math.min(radio, ancho / 2, alto / 2);
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + ancho - r, y);
    ctx.quadraticCurveTo(x + ancho, y, x + ancho, y + r);
    ctx.lineTo(x + ancho, y + alto - r);
    ctx.quadraticCurveTo(x + ancho, y + alto, x + ancho - r, y + alto);
    ctx.lineTo(x + r, y + alto);
    ctx.quadraticCurveTo(x, y + alto, x, y + alto - r);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.closePath();
    ctx.fillStyle = color;
    ctx.fill();
}

function dibujarLogoCanvas(ctx, x, y, factor) {
    const t = (valor) => valor * factor;
    rectRedondeado(ctx, x + t(4), y + t(7), t(23), t(16), t(4), '#EF5A24');
    rectRedondeado(ctx, x + t(13), y + t(16), t(23), t(16), t(4), '#FFB38A');
    rectRedondeado(ctx, x + t(19), y + t(21), t(11), t(6.5), t(1.8), '#0C192B');
}

/* --------------------------------------------------------------------------
 * Normalización del contenido recibido del servidor
 * ------------------------------------------------------------------------ */

function normalizarContenido(contenido) {
    const esc = contenido?.escenario ?? {};

    return {
        version: 1,
        escenario: {
            ancho: limitar(Math.round(Number(esc.ancho) || 1600), 800, 4000),
            alto: limitar(Math.round(Number(esc.alto) || 1000), 500, 3000),
            fondo: esHex(esc.fondo) ? String(esc.fondo).toLowerCase() : '#fbfaf7',
            grilla: limitar(Math.round(Number(esc.grilla) || 20), 5, 100),
        },
        elementos: (Array.isArray(contenido?.elementos) ? contenido.elementos : []).map((e) => ({
            id: String(e.id),
            tipo: Object.prototype.hasOwnProperty.call(ETIQUETAS, e.tipo) ? e.tipo : 'etiqueta',
            nombre: String(e.nombre ?? ''),
            x: redondear(e.x),
            y: redondear(e.y),
            ancho: limitar(redondear(Number(e.ancho) || 60), 10, 4000),
            alto: limitar(redondear(Number(e.alto) || 40), 10, 4000),
            rotacion: redondear(e.rotacion),
            color: esHex(e.color) ? String(e.color).toLowerCase() : '#12243b',
            notas: String(e.notas ?? ''),
        })),
    };
}

/* --------------------------------------------------------------------------
 * Componente Alpine
 * ------------------------------------------------------------------------ */

export default function editorPlano(config) {
    const configInicial = config ?? {};
    const puedeEditarInicial = Boolean(configInicial.puedeEditar);
    const existePlanoInicial = Boolean(configInicial.existePlano);

    // Objetos Konva y estado no reactivo (viven fuera de Alpine).
    let stage = null;
    let capaFondo = null;
    let capaElementos = null;
    let capaGuia = null;
    let transformer = null;
    let contenedor = null;
    let observador = null;
    const nodos = new Map();
    let guardadoJson = null;
    let snapshotEnCurso = null;
    let firmaEscenario = '';
    let contadorId = 0;
    let temporizadorToast = null;
    let temporizadorImpresion = null;
    let pinchActivo = false;
    let seMovioFondo = false;
    let limpiarEventos = () => {};

    return {
        /* --------------------------------------------------------------
         * Estado reactivo
         * ------------------------------------------------------------ */
        estado: {
            version: 1,
            escenario: { ancho: 1600, alto: 1000, fondo: '#fbfaf7', grilla: 20 },
            elementos: [],
        },
        seleccionActual: null,
        historial: [],
        indiceHistorial: 0,
        iman: true,
        zoom: 1,
        sucio: false,
        puedeEditar: puedeEditarInicial,
        existePlano: existePlanoInicial,
        guardando: false,
        exportando: false,
        sinPlano: false,
        toast: { visible: false, mensaje: '', tipo: 'exito' },
        urlImpresion: '',
        coloresRapidos: ['#0c192b', '#12243b', '#1b3350', '#b08a5a', '#64748b', '#0ea5e9', '#10b981', '#ef5a24', '#e11d48'],

        /* --------------------------------------------------------------
         * Getters
         * ------------------------------------------------------------ */
        get elementoSeleccionado() {
            if (!this.seleccionActual) return null;
            return this.estado.elementos.find((e) => e.id === this.seleccionActual) ?? null;
        },

        get elementosLista() {
            return [...this.estado.elementos].reverse();
        },

        get zoomPorcentaje() {
            return `${Math.round(this.zoom * 100)}%`;
        },

        get puedeDeshacer() {
            return this.historial.length > 0 && this.indiceHistorial > 0;
        },

        get puedeRehacer() {
            return this.historial.length > 0 && this.indiceHistorial < this.historial.length - 1;
        },

        get puedeSubir() {
            const el = this.elementoSeleccionado;
            if (!el) return false;
            return this.estado.elementos.findIndex((e) => e.id === el.id) < this.estado.elementos.length - 1;
        },

        get puedeBajar() {
            const el = this.elementoSeleccionado;
            if (!el) return false;
            return this.estado.elementos.findIndex((e) => e.id === el.id) > 0;
        },

        /* --------------------------------------------------------------
         * Ciclo de vida
         * ------------------------------------------------------------ */
        init() {
            this.puedeEditar = puedeEditarInicial;
            this.existePlano = existePlanoInicial;

            const contenido = configInicial.contenido;
            const hayPlano = contenido && typeof contenido === 'object' && Array.isArray(contenido.elementos);

            if (!hayPlano) {
                this.sinPlano = true;
                return;
            }

            const estadoInicial = normalizarContenido(contenido);
            this.estado = estadoInicial;

            const inicial = this.serializarEstado(estadoInicial);
            this.historial = [inicial];
            this.indiceHistorial = 0;
            guardadoJson = existePlanoInicial ? inicial : null;
            this.sucio = guardadoJson === null;

            this.$nextTick(() => {
                this.iniciarLienzo();
            });
        },

        destroy() {
            limpiarEventos();
            if (observador) {
                observador.disconnect();
                observador = null;
            }
            if (temporizadorToast) clearTimeout(temporizadorToast);
            if (temporizadorImpresion) clearTimeout(temporizadorImpresion);
            if (stage) {
                stage.destroy();
                stage = null;
            }
            nodos.clear();
        },

        /* --------------------------------------------------------------
         * Inicialización de Konva
         * ------------------------------------------------------------ */
        iniciarLienzo() {
            contenedor = this.$refs.canvas;
            if (!contenedor || stage) {
                return;
            }

            stage = new Konva.Stage({
                container: contenedor,
                width: Math.max(120, contenedor.clientWidth),
                height: Math.max(120, contenedor.clientHeight),
            });

            capaFondo = new Konva.Layer();
            capaElementos = new Konva.Layer();
            capaGuia = new Konva.Layer({ listening: false });
            stage.add(capaFondo);
            stage.add(capaElementos);
            stage.add(capaGuia);

            transformer = new Konva.Transformer({
                rotateEnabled: true,
                enabledAnchors: [
                    'top-left',
                    'top-center',
                    'top-right',
                    'middle-left',
                    'middle-right',
                    'bottom-left',
                    'bottom-center',
                    'bottom-right',
                ],
                keepRatio: false,
                rotationSnaps: [0, 45, 90, 135, 180, 225, 270, 315],
                rotationSnapTolerance: 7,
                borderStroke: '#ef5a24',
                anchorStroke: '#ef5a24',
                anchorFill: '#ffffff',
                ignoreStroke: true,
                boundBoxFunc: (viejo, nuevo) => {
                    if (Math.abs(nuevo.width) < 10 || Math.abs(nuevo.height) < 10) return viejo;
                    if (Math.abs(nuevo.width) > 6500 || Math.abs(nuevo.height) > 6500) return viejo;
                    return nuevo;
                },
            });
            capaElementos.add(transformer);

            // Al terminar de transformar, pasamos escala a dimensiones reales.
            transformer.on('transformend', () => {
                if (!this.puedeEditar) return;
                const seleccionados = transformer.nodes();
                if (!seleccionados.length) return;

                const nodo = seleccionados[0];
                const el = this.buscarElemento(nodo.id());
                if (!el) return;

                const escalaX = nodo.scaleX();
                const escalaY = nodo.scaleY();
                const ancho = limitar(redondear(el.ancho * Math.abs(escalaX)), 10, 4000);
                const alto = limitar(redondear(el.alto * Math.abs(escalaY)), 10, 4000);
                const centroX = nodo.x();
                const centroY = nodo.y();

                // Dejamos el nodo a escala 1; el vigilante de estado lo reconstruye.
                nodo.scale({ x: 1, y: 1 });

                el.ancho = ancho;
                el.alto = alto;
                el.x = limitar(redondear(centroX - ancho / 2), -10000, 20000);
                el.y = limitar(redondear(centroY - alto / 2), -10000, 20000);
                el.rotacion = normalizarAngulo(nodo.rotation());

                this.registrarHistorial();
            });

            // Arrastrar el fondo (con mouse o un dedo) desplaza la vista. El paneo
            // se resuelve a mano para no pelear con el arrastre de los elementos.
            let paneo = null;

            const onPanMove = (ev) => {
                if (!paneo || !stage) return;

                let punto = null;
                if (ev.touches) {
                    if (ev.touches.length !== 1) {
                        paneo = null;
                        return;
                    }
                    punto = ev.touches[0];
                    ev.preventDefault();
                } else {
                    punto = ev;
                }

                const dx = punto.clientX - paneo.x;
                const dy = punto.clientY - paneo.y;
                if (Math.abs(dx) + Math.abs(dy) > 3) paneo.movido = true;

                stage.position({ x: paneo.stageX + dx, y: paneo.stageY + dy });
                stage.batchDraw();
            };

            const onPanEnd = (ev) => {
                if (!paneo) return;
                if (ev.touches && ev.touches.length > 0) return;
                if (paneo.movido) seMovioFondo = true;
                paneo = null;
            };

            stage.on('mousedown touchstart', (e) => {
                if (pinchActivo || !stage) {
                    paneo = null;
                    return;
                }

                const objetivo = e.target;
                const sobreFondo = objetivo === stage || (objetivo.getLayer && objetivo.getLayer() === capaFondo);
                if (!sobreFondo) {
                    paneo = null;
                    return;
                }

                const evt = e.evt;
                if (evt.touches && evt.touches.length > 1) {
                    paneo = null;
                    return;
                }

                const punto = evt.touches ? evt.touches[0] : evt;
                paneo = {
                    x: punto.clientX,
                    y: punto.clientY,
                    stageX: stage.x(),
                    stageY: stage.y(),
                    movido: false,
                };
                seMovioFondo = false;
            });

            window.addEventListener('mousemove', onPanMove);
            window.addEventListener('mouseup', onPanEnd);
            window.addEventListener('touchmove', onPanMove, { passive: false });
            window.addEventListener('touchend', onPanEnd);
            window.addEventListener('touchcancel', onPanEnd);

            stage.on('click tap', (e) => {
                if (seMovioFondo) {
                    seMovioFondo = false;
                    return;
                }
                const objetivo = e.target;
                // Las anclas del transformer no deben deseleccionar el elemento.
                if (objetivo === transformer || (objetivo.getParent && objetivo.getParent() === transformer)) {
                    return;
                }
                if (objetivo === stage || (objetivo.getLayer && objetivo.getLayer() === capaFondo)) {
                    this.seleccionar(null);
                    return;
                }
                const grupo = objetivo.findAncestor('.elemento', true);
                if (grupo) this.seleccionar(grupo.id());
            });

            // Zoom con rueda del mouse / trackpad alrededor del puntero.
            stage.on('wheel', (e) => {
                e.evt.preventDefault();
                const puntero = stage.getPointerPosition();
                if (!puntero) return;
                const factor = e.evt.deltaY > 0 ? 1 / 1.1 : 1.1;
                this.aplicarZoom(stage.scaleX() * factor, puntero.x, puntero.y);
            });

            // Zoom con pinza táctil (dos dedos) y desplazamiento del punto medio.
            let pinza = null;
            const limitesContenedor = () => {
                const rect = contenedor.getBoundingClientRect();
                return { left: rect.left, top: rect.top };
            };
            const datosPinza = (ev) => {
                const [a, b] = [ev.touches[0], ev.touches[1]];
                const rect = limitesContenedor();
                return {
                    distancia: Math.max(1, Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY)),
                    centro: {
                        x: (a.clientX + b.clientX) / 2 - rect.left,
                        y: (a.clientY + b.clientY) / 2 - rect.top,
                    },
                };
            };
            const onTouchStart = (ev) => {
                if (ev.touches.length !== 2 || !stage) return;
                ev.preventDefault();
                const datos = datosPinza(ev);
                pinza = { ...datos, escala: stage.scaleX() };
                pinchActivo = true;
            };
            const onTouchMove = (ev) => {
                if (ev.touches.length !== 2 || !pinza || !stage) return;
                ev.preventDefault();
                const datos = datosPinza(ev);
                const nuevaEscala = pinza.escala * (datos.distancia / pinza.distancia);
                this.aplicarZoom(nuevaEscala, pinza.centro.x, pinza.centro.y);
                stage.position({
                    x: stage.x() + (datos.centro.x - pinza.centro.x),
                    y: stage.y() + (datos.centro.y - pinza.centro.y),
                });
                stage.batchDraw();
            };
            const onTouchEnd = (ev) => {
                if (ev.touches.length < 2) {
                    pinza = null;
                    if (pinchActivo) {
                        pinchActivo = false;
                        seMovioFondo = true;
                    }
                }
            };

            contenedor.addEventListener('touchstart', onTouchStart, { passive: false });
            contenedor.addEventListener('touchmove', onTouchMove, { passive: false });
            contenedor.addEventListener('touchend', onTouchEnd);
            contenedor.addEventListener('touchcancel', onTouchEnd);

            // Atajos de teclado.
            const onKeyDown = (ev) => {
                const objetivo = ev.target;
                const etiqueta = (objetivo?.tagName || '').toUpperCase();
                const escribiendo = ['INPUT', 'TEXTAREA', 'SELECT'].includes(etiqueta) || Boolean(objetivo?.isContentEditable);
                const meta = ev.ctrlKey || ev.metaKey;
                const tecla = (ev.key || '').toLowerCase();

                if (ev.key === 'Escape' && !escribiendo) {
                    this.seleccionar(null);
                    return;
                }
                if (meta && tecla === 's') {
                    ev.preventDefault();
                    if (this.puedeEditar) this.guardar();
                    return;
                }
                if (!this.puedeEditar) return;

                if (meta && tecla === 'z') {
                    if (escribiendo) return;
                    ev.preventDefault();
                    if (ev.shiftKey) this.rehacer();
                    else this.deshacer();
                    return;
                }
                if (meta && tecla === 'y') {
                    if (escribiendo) return;
                    ev.preventDefault();
                    this.rehacer();
                    return;
                }
                if (escribiendo) return;

                if (meta && tecla === 'd') {
                    ev.preventDefault();
                    this.duplicarSeleccionado();
                    return;
                }
                if (!this.seleccionActual) return;

                if (ev.key === 'Delete' || ev.key === 'Backspace') {
                    ev.preventDefault();
                    this.eliminarSeleccionado();
                    return;
                }

                const paso = ev.shiftKey ? 1 : (this.estado.escenario.grilla || 10);
                const desplazamientos = {
                    ArrowLeft: [-paso, 0],
                    ArrowRight: [paso, 0],
                    ArrowUp: [0, -paso],
                    ArrowDown: [0, paso],
                };
                const delta = desplazamientos[ev.key];
                if (delta) {
                    ev.preventDefault();
                    this.moverSeleccionado(delta[0], delta[1]);
                }
            };

            const onBeforeUnload = (ev) => {
                if (this.sucio && !this.guardando) {
                    ev.preventDefault();
                    ev.returnValue = '';
                }
            };

            window.addEventListener('keydown', onKeyDown);
            window.addEventListener('beforeunload', onBeforeUnload);

            limpiarEventos = () => {
                window.removeEventListener('keydown', onKeyDown);
                window.removeEventListener('beforeunload', onBeforeUnload);
                window.removeEventListener('mousemove', onPanMove);
                window.removeEventListener('mouseup', onPanEnd);
                window.removeEventListener('touchmove', onPanMove);
                window.removeEventListener('touchend', onPanEnd);
                window.removeEventListener('touchcancel', onPanEnd);
                contenedor?.removeEventListener('touchstart', onTouchStart);
                contenedor?.removeEventListener('touchmove', onTouchMove);
                contenedor?.removeEventListener('touchend', onTouchEnd);
                contenedor?.removeEventListener('touchcancel', onTouchEnd);
            };

            // Reconciliación reactiva: cualquier cambio en `estado` actualiza Konva.
            this.$watch('estado', () => {
                this.actualizarSucio();
                this.sincronizar();
            });

            // Redimensionar el contenedor mantiene el lienzo al día.
            if (typeof ResizeObserver !== 'undefined') {
                observador = new ResizeObserver(() => {
                    if (!stage || !contenedor) return;
                    const ancho = Math.max(120, contenedor.clientWidth);
                    const alto = Math.max(120, contenedor.clientHeight);
                    if (ancho !== stage.width() || alto !== stage.height()) {
                        stage.size({ width: ancho, height: alto });
                        stage.batchDraw();
                    }
                });
                observador.observe(contenedor);
            }

            this.estilizarTransformer();
            this.dibujarFondo();
            this.sincronizar();
            this.ajustarVista();
            this.programarImpresion();
        },

        /* --------------------------------------------------------------
         * Sincronización estado -> Konva
         * ------------------------------------------------------------ */
        dibujarFondo() {
            if (!capaFondo) return;
            dibujarFondoEnCapa(capaFondo, this.estado.escenario, this.zoom || 1);
            firmaEscenario = this.firmaEscenario();
            capaFondo.batchDraw();
        },

        firmaEscenario() {
            const esc = this.estado.escenario;
            return `${esc.ancho}|${esc.alto}|${esc.fondo}|${esc.grilla}`;
        },

        sincronizar() {
            if (!stage || !capaElementos) return;

            if (this.firmaEscenario() !== firmaEscenario) {
                this.dibujarFondo();
            }

            const ids = new Set(this.estado.elementos.map((e) => e.id));

            for (const [id, nodo] of nodos) {
                if (!ids.has(id)) {
                    if (this.seleccionActual === id && transformer) transformer.nodes([]);
                    nodo.destroy();
                    nodos.delete(id);
                }
            }

            for (const el of this.estado.elementos) {
                let nodo = nodos.get(el.id);
                const firma = firmaElemento(el);

                if (nodo && nodo.getAttr('firma') !== firma) {
                    const eraSeleccionado = this.seleccionActual === el.id;
                    if (eraSeleccionado && transformer) transformer.nodes([]);
                    nodo.destroy();
                    nodos.delete(el.id);
                    nodo = null;
                    if (eraSeleccionado) {
                        // Se reemplaza por un nodo nuevo más abajo y se reengancha.
                    }
                }

                if (!nodo) {
                    nodo = this.crearNodo(el);
                    nodos.set(el.id, nodo);
                    capaElementos.add(nodo);
                }

                nodo.position({ x: el.x + el.ancho / 2, y: el.y + el.alto / 2 });
                nodo.offsetX(el.ancho / 2);
                nodo.offsetY(el.alto / 2);
                nodo.width(el.ancho);
                nodo.height(el.alto);
                nodo.rotation(el.rotacion || 0);
                nodo.draggable(this.puedeEditar);
                nodo.moveToTop();
            }

            if (transformer) transformer.moveToTop();

            if (this.seleccionActual && !nodos.has(this.seleccionActual)) {
                this.seleccionActual = null;
            }

            this.aplicarSeleccion();
            capaElementos.batchDraw();
            capaGuia?.batchDraw();
        },

        crearNodo(el) {
            const id = String(el.id);
            const grupo = crearGrupo(el, { draggable: this.puedeEditar, conHit: true });

            grupo.on('dragstart', () => {
                if (!this.puedeEditar) return;
                if (this.seleccionActual !== id) this.seleccionar(id);
            });

            grupo.on('dragmove', () => {
                if (!this.puedeEditar) return;
                const actual = this.buscarElemento(id);
                if (!actual) return;

                const propuestaX = grupo.x() - actual.ancho / 2;
                const propuestaY = grupo.y() - actual.alto / 2;
                const ajuste = this.alinearElemento(actual, propuestaX, propuestaY);

                grupo.position({ x: ajuste.x + actual.ancho / 2, y: ajuste.y + actual.alto / 2 });

                if (this.iman && (ajuste.guiaX !== null || ajuste.guiaY !== null)) {
                    this.dibujarGuias(ajuste.guiaX, ajuste.guiaY);
                } else {
                    this.limpiarGuias();
                }
            });

            grupo.on('dragend', () => {
                this.limpiarGuias();
                if (!this.puedeEditar) return;
                const actual = this.buscarElemento(id);
                if (!actual) return;

                actual.x = limitar(redondear(grupo.x() - actual.ancho / 2), -10000, 20000);
                actual.y = limitar(redondear(grupo.y() - actual.alto / 2), -10000, 20000);
                this.registrarHistorial();
            });

            return grupo;
        },

        /**
         * Calcula la posición final durante un arrastre: imán a grilla y
         * alineación con los bordes/centros del escenario y de otros elementos.
         */
        alinearElemento(el, x, y) {
            const esc = this.estado.escenario;
            const grilla = esc.grilla || 20;
            const umbral = 8 / (this.zoom || 1);
            let ajusteX = null;
            let ajusteY = null;

            if (this.iman) {
                const candX = [esc.ancho / 2];
                const candY = [esc.alto / 2];

                for (const otro of this.estado.elementos) {
                    if (otro.id === el.id) continue;
                    candX.push(otro.x, otro.x + otro.ancho / 2, otro.x + otro.ancho);
                    candY.push(otro.y, otro.y + otro.alto / 2, otro.y + otro.alto);
                }

                for (const punto of [x, x + el.ancho / 2, x + el.ancho]) {
                    for (const candidato of candX) {
                        const delta = candidato - punto;
                        if (Math.abs(delta) <= umbral && (ajusteX === null || Math.abs(delta) < Math.abs(ajusteX.delta))) {
                            ajusteX = { delta, guia: candidato };
                        }
                    }
                }

                for (const punto of [y, y + el.alto / 2, y + el.alto]) {
                    for (const candidato of candY) {
                        const delta = candidato - punto;
                        if (Math.abs(delta) <= umbral && (ajusteY === null || Math.abs(delta) < Math.abs(ajusteY.delta))) {
                            ajusteY = { delta, guia: candidato };
                        }
                    }
                }
            }

            let nx;
            let ny;
            let guiaX = null;
            let guiaY = null;

            if (ajusteX) {
                nx = x + ajusteX.delta;
                guiaX = ajusteX.guia;
            } else if (this.iman) {
                nx = Math.round(x / grilla) * grilla;
            } else {
                nx = x;
            }

            if (ajusteY) {
                ny = y + ajusteY.delta;
                guiaY = ajusteY.guia;
            } else if (this.iman) {
                ny = Math.round(y / grilla) * grilla;
            } else {
                ny = y;
            }

            return { x: nx, y: ny, guiaX, guiaY };
        },

        dibujarGuias(guiaX, guiaY) {
            if (!capaGuia) return;
            capaGuia.destroyChildren();

            const esc = this.estado.escenario;
            const inv = 1 / (this.zoom || 1);
            const estilo = {
                stroke: '#ef5a24',
                strokeWidth: 1.5 * inv,
                dash: [6 * inv, 5 * inv],
                listening: false,
            };

            if (guiaX !== null) {
                capaGuia.add(new Konva.Line({ ...estilo, points: [guiaX, -60, guiaX, esc.alto + 60] }));
            }
            if (guiaY !== null) {
                capaGuia.add(new Konva.Line({ ...estilo, points: [-60, guiaY, esc.ancho + 60, guiaY] }));
            }
            capaGuia.batchDraw();
        },

        limpiarGuias() {
            if (!capaGuia) return;
            if (capaGuia.getChildren().length) {
                capaGuia.destroyChildren();
                capaGuia.batchDraw();
            }
        },

        /* --------------------------------------------------------------
         * Selección y transformer
         * ------------------------------------------------------------ */
        buscarElemento(id) {
            return this.estado.elementos.find((e) => e.id === id) ?? null;
        },

        seleccionar(id) {
            if (id !== null && !this.buscarElemento(id)) {
                id = null;
            }
            this.seleccionActual = id;
            this.aplicarSeleccion();
        },

        aplicarSeleccion() {
            if (!transformer) return;
            const nodo = this.seleccionActual ? nodos.get(this.seleccionActual) : null;
            if (this.puedeEditar && nodo) {
                transformer.nodes([nodo]);
            } else {
                transformer.nodes([]);
            }
            transformer.getLayer()?.batchDraw();
        },

        estilizarTransformer() {
            if (!transformer) return;
            const escala = this.zoom || 1;
            transformer.borderStrokeWidth(1.5 / escala);
            transformer.anchorSize(11 / escala);
            transformer.anchorCornerRadius(3 / escala);
            transformer.rotateAnchorOffset(30 / escala);
            transformer.padding(2 / escala);
            transformer.forceUpdate();
        },

        /* --------------------------------------------------------------
         * Vista: zoom y paneo
         * ------------------------------------------------------------ */
        ajustarVista() {
            if (!stage) return;
            const anchoVista = stage.width();
            const altoVista = stage.height();
            const esc = this.estado.escenario;
            const margen = 28;

            const escala = limitar(
                Math.min((anchoVista - margen * 2) / esc.ancho, (altoVista - margen * 2) / esc.alto, 1.5),
                0.2,
                3,
            );

            this.zoom = escala;
            stage.scale({ x: escala, y: escala });
            stage.position({
                x: (anchoVista - esc.ancho * escala) / 2,
                y: (altoVista - esc.alto * escala) / 2,
            });
            this.estilizarTransformer();
            this.dibujarFondo();
            stage.batchDraw();
        },

        aplicarZoom(nuevaEscala, puntoX, puntoY) {
            if (!stage) return;
            const escalaActual = stage.scaleX() || 1;
            const escala = limitar(nuevaEscala, 0.2, 3);

            const mundoX = (puntoX - stage.x()) / escalaActual;
            const mundoY = (puntoY - stage.y()) / escalaActual;

            stage.scale({ x: escala, y: escala });
            stage.position({
                x: puntoX - mundoX * escala,
                y: puntoY - mundoY * escala,
            });

            this.zoom = escala;
            this.estilizarTransformer();
            this.dibujarFondo();
            stage.batchDraw();
        },

        acercar() {
            if (!stage) return;
            this.aplicarZoom(stage.scaleX() * 1.2, stage.width() / 2, stage.height() / 2);
        },

        alejar() {
            if (!stage) return;
            this.aplicarZoom(stage.scaleX() / 1.2, stage.width() / 2, stage.height() / 2);
        },

        restablecerVista() {
            this.ajustarVista();
        },

        centroVista() {
            if (!stage) {
                return { x: this.estado.escenario.ancho / 2, y: this.estado.escenario.alto / 2 };
            }
            const escala = stage.scaleX() || 1;
            return {
                x: (stage.width() / 2 - stage.x()) / escala,
                y: (stage.height() / 2 - stage.y()) / escala,
            };
        },

        /* --------------------------------------------------------------
         * Serialización e historial
         * ------------------------------------------------------------ */
        serializarEstado(estado) {
            const esc = estado.escenario;
            return JSON.stringify({
                version: 1,
                escenario: {
                    ancho: Math.round(Number(esc.ancho) || 1600),
                    alto: Math.round(Number(esc.alto) || 1000),
                    fondo: String(esc.fondo || '#fbfaf7').toLowerCase(),
                    grilla: Math.round(Number(esc.grilla) || 20),
                },
                elementos: estado.elementos.map((e) => ({
                    id: String(e.id),
                    tipo: String(e.tipo),
                    nombre: String(e.nombre ?? '').trim(),
                    x: redondear(e.x),
                    y: redondear(e.y),
                    ancho: redondear(e.ancho),
                    alto: redondear(e.alto),
                    rotacion: redondear(e.rotacion),
                    color: String(e.color).toLowerCase(),
                    notas: String(e.notas ?? '').trim(),
                })),
            });
        },

        serializar() {
            return this.serializarEstado(this.estado);
        },

        actualizarSucio() {
            this.sucio = guardadoJson === null ? true : this.serializar() !== guardadoJson;
        },

        registrarHistorial() {
            const snapshot = this.serializar();
            const actual = this.historial[this.indiceHistorial];

            if (actual !== snapshot) {
                this.historial = this.historial.slice(0, this.indiceHistorial + 1);
                this.historial.push(snapshot);
                if (this.historial.length > 60) this.historial.shift();
                this.indiceHistorial = this.historial.length - 1;
            }

            this.actualizarSucio();
            this.programarImpresion();
        },

        aplicarSnapshot(snapshot) {
            const datos = JSON.parse(snapshot);
            this.estado = {
                version: 1,
                escenario: datos.escenario,
                elementos: datos.elementos,
            };
            if (this.seleccionActual && !this.estado.elementos.some((e) => e.id === this.seleccionActual)) {
                this.seleccionActual = null;
            }
            this.actualizarSucio();
            this.programarImpresion();
        },

        deshacer() {
            if (!this.puedeDeshacer) return;
            this.indiceHistorial -= 1;
            this.aplicarSnapshot(this.historial[this.indiceHistorial]);
        },

        rehacer() {
            if (!this.puedeRehacer) return;
            this.indiceHistorial += 1;
            this.aplicarSnapshot(this.historial[this.indiceHistorial]);
        },

        /* --------------------------------------------------------------
         * Operaciones de edición
         * ------------------------------------------------------------ */
        generarId(tipo) {
            let id = '';
            do {
                contadorId += 1;
                id = `${tipo}-${Date.now().toString(36)}${contadorId.toString(36)}`.slice(0, 40);
            } while (this.buscarElemento(id));
            return id;
        },

        agregarElemento(tipo) {
            if (!this.puedeEditar || !stage) return;
            if (this.estado.elementos.length >= MAX_ELEMENTOS) {
                this.mostrarToast('El plano alcanzó el máximo de 300 elementos.', 'error');
                return;
            }

            const dimensiones = DIMENSIONES[tipo] || { ancho: 120, alto: 80 };
            const etiqueta = ETIQUETAS[tipo] || 'Elemento';
            const total = this.estado.elementos.filter((e) => e.tipo === tipo).length + 1;
            const centro = this.centroVista();
            const esc = this.estado.escenario;
            const escalon = ((this.estado.elementos.length % 5) - 2) * 20;

            let x = centro.x - dimensiones.ancho / 2 + escalon;
            let y = centro.y - dimensiones.alto / 2 + escalon;
            const grilla = esc.grilla || 20;
            x = Math.round(x / grilla) * grilla;
            y = Math.round(y / grilla) * grilla;
            x = limitar(x, 0, Math.max(0, esc.ancho - dimensiones.ancho));
            y = limitar(y, 0, Math.max(0, esc.alto - dimensiones.alto));

            const elemento = {
                id: this.generarId(tipo),
                tipo,
                nombre: `${etiqueta} ${total}`.slice(0, 80),
                x,
                y,
                ancho: dimensiones.ancho,
                alto: dimensiones.alto,
                rotacion: 0,
                color: COLORES[tipo] || '#12243b',
                notas: '',
            };

            this.estado.elementos.push(elemento);
            this.seleccionar(elemento.id);
            this.registrarHistorial();
        },

        duplicarSeleccionado() {
            const el = this.elementoSeleccionado;
            if (!el || !this.puedeEditar) return;
            if (this.estado.elementos.length >= MAX_ELEMENTOS) {
                this.mostrarToast('El plano alcanzó el máximo de 300 elementos.', 'error');
                return;
            }

            const grilla = this.estado.escenario.grilla || 20;
            const indice = this.estado.elementos.findIndex((e) => e.id === el.id);
            const copia = {
                ...el,
                id: this.generarId(el.tipo),
                nombre: `${el.nombre || ETIQUETAS[el.tipo] || 'Elemento'} copia`.slice(0, 80),
                x: limitar(redondear(el.x + grilla), -10000, 20000),
                y: limitar(redondear(el.y + grilla), -10000, 20000),
            };

            this.estado.elementos.splice(indice + 1, 0, copia);
            this.seleccionar(copia.id);
            this.registrarHistorial();
        },

        eliminarSeleccionado() {
            const el = this.elementoSeleccionado;
            if (!el || !this.puedeEditar) return;

            const id = el.id;
            this.estado.elementos = this.estado.elementos.filter((e) => e.id !== id);
            this.seleccionActual = null;
            if (transformer) transformer.nodes([]);
            this.registrarHistorial();
        },

        moverSeleccionado(dx, dy) {
            const el = this.elementoSeleccionado;
            if (!el || !this.puedeEditar) return;

            el.x = limitar(redondear(el.x + dx), -10000, 20000);
            el.y = limitar(redondear(el.y + dy), -10000, 20000);
            this.registrarHistorial();
        },

        subirCapa() {
            const el = this.elementoSeleccionado;
            if (!el || !this.puedeEditar) return;
            const indice = this.estado.elementos.findIndex((e) => e.id === el.id);
            if (indice < 0 || indice >= this.estado.elementos.length - 1) return;

            const [movido] = this.estado.elementos.splice(indice, 1);
            this.estado.elementos.splice(indice + 1, 0, movido);
            this.registrarHistorial();
        },

        bajarCapa() {
            const el = this.elementoSeleccionado;
            if (!el || !this.puedeEditar) return;
            const indice = this.estado.elementos.findIndex((e) => e.id === el.id);
            if (indice <= 0) return;

            const [movido] = this.estado.elementos.splice(indice, 1);
            this.estado.elementos.splice(indice - 1, 0, movido);
            this.registrarHistorial();
        },

        fijarNumero(campo, valor, minimo, maximo) {
            const el = this.elementoSeleccionado;
            if (!el || !this.puedeEditar) return;

            const numero = Number(String(valor).replace(',', '.'));
            const base = Number.isFinite(numero) ? numero : el[campo];
            el[campo] = limitar(redondear(base), minimo, maximo);
            this.registrarHistorial();
        },

        cambiarColor(color) {
            const el = this.elementoSeleccionado;
            if (!el || !this.puedeEditar || !esHex(color)) return;
            el.color = String(color).toLowerCase();
            this.registrarHistorial();
        },

        fijarEscenario(campo, valor) {
            if (!this.puedeEditar) return;
            const esc = this.estado.escenario;

            if (campo === 'fondo') {
                if (esHex(valor)) esc.fondo = String(valor).toLowerCase();
            } else if (campo === 'ancho') {
                esc.ancho = limitar(Math.round(Number(valor) || esc.ancho), 800, 4000);
            } else if (campo === 'alto') {
                esc.alto = limitar(Math.round(Number(valor) || esc.alto), 500, 3000);
            } else if (campo === 'grilla') {
                esc.grilla = limitar(Math.round(Number(valor) || esc.grilla), 5, 100);
            }

            this.registrarHistorial();
        },

        etiquetaTipo(tipo) {
            return ETIQUETAS[tipo] || tipo;
        },

        /* --------------------------------------------------------------
         * Guardado
         * ------------------------------------------------------------ */
        async guardar() {
            if (!this.puedeEditar || this.guardando || !stage) return;
            if (this.historial.length === 0) return;

            const snapshot = this.serializar();
            if (guardadoJson !== null && snapshot === guardadoJson) return;

            snapshotEnCurso = snapshot;
            this.guardando = true;

            try {
                await this.$wire.guardar(snapshot);
            } catch (error) {
                console.error(error);
                snapshotEnCurso = null;
                this.guardando = false;
                this.mostrarToast('No se pudo guardar el plano. Revisá la conexión e intentá de nuevo.', 'error');
            }
        },

        alGuardar(detalle) {
            this.guardando = false;

            if (snapshotEnCurso !== null) {
                guardadoJson = snapshotEnCurso;
                snapshotEnCurso = null;
            }

            this.actualizarSucio();
            this.mostrarToast(detalle?.mensaje || 'Plano guardado correctamente.', 'exito');
            this.programarImpresion();
        },

        alError(detalle) {
            snapshotEnCurso = null;
            this.guardando = false;
            this.mostrarToast(detalle?.mensaje || 'No se pudo guardar el plano.', 'error');
        },

        mostrarToast(mensaje, tipo = 'exito') {
            this.toast = { visible: true, mensaje, tipo };
            if (temporizadorToast) clearTimeout(temporizadorToast);
            temporizadorToast = setTimeout(() => {
                this.toast = { ...this.toast, visible: false };
            }, 3800);
        },

        /* --------------------------------------------------------------
         * Exportación PNG e impresión
         * ------------------------------------------------------------ */
        async generarImagen() {
            if (document.fonts?.ready) {
                try {
                    await document.fonts.ready;
                } catch (error) {
                    // Sin fuentes listas usamos las de respaldo.
                }
            }

            const escenario = this.estado.escenario;
            const elementos = this.estado.elementos.map((e) => ({ ...e }));

            const contenedorOff = document.createElement('div');
            contenedorOff.style.cssText = 'position:fixed;left:-100000px;top:0;width:0;height:0;overflow:hidden;pointer-events:none;';
            document.body.appendChild(contenedorOff);

            let stageOff = null;

            try {
                stageOff = new Konva.Stage({
                    container: contenedorOff,
                    width: escenario.ancho,
                    height: escenario.alto,
                });
                const capa = new Konva.Layer({ listening: false });
                stageOff.add(capa);
                construirEscena(capa, escenario, elementos);
                capa.draw();

                const escala = 2;
                const lienzoPlano = stageOff.toCanvas({ pixelRatio: escala });

                const cabecera = 104;
                const pie = 52;
                const anchoCss = escenario.ancho;
                const altoCss = escenario.alto;

                const final = document.createElement('canvas');
                final.width = Math.round(anchoCss * escala);
                final.height = Math.round((cabecera + altoCss + pie) * escala);
                const ctx = final.getContext('2d');
                ctx.scale(escala, escala);

                // Cabecera de marca.
                ctx.fillStyle = '#07111f';
                ctx.fillRect(0, 0, anchoCss, cabecera);
                ctx.fillStyle = '#ef5a24';
                ctx.fillRect(0, cabecera - 4, anchoCss, 4);

                dibujarLogoCanvas(ctx, 36, 24, 1.25);

                ctx.textAlign = 'left';
                ctx.textBaseline = 'alphabetic';
                ctx.fillStyle = '#ffffff';
                ctx.font = "700 30px 'Space Grotesk', 'Instrument Sans', sans-serif";
                ctx.fillText('Displaysur', 106, 55);
                ctx.fillStyle = '#cbd5e1';
                ctx.font = "500 13px 'Instrument Sans', sans-serif";
                ctx.fillText('Alquiler de equipos para eventos', 106.5, 76);

                const titulo = configInicial.titulo || 'Plano del evento';
                const subtitulo = configInicial.subtitulo || '';
                ctx.textAlign = 'right';
                ctx.fillStyle = '#ffffff';
                ctx.font = "700 18px 'Space Grotesk', 'Instrument Sans', sans-serif";
                ctx.fillText(titulo, anchoCss - 36, 51, anchoCss * 0.52);
                ctx.fillStyle = '#cbd5e1';
                ctx.font = "500 13px 'Instrument Sans', sans-serif";
                ctx.fillText(subtitulo, anchoCss - 36, 75, anchoCss * 0.56);

                // Plano.
                ctx.textAlign = 'left';
                ctx.drawImage(lienzoPlano, 0, cabecera, anchoCss, altoCss);
                ctx.strokeStyle = '#cfc6b5';
                ctx.lineWidth = 1;
                ctx.strokeRect(0.5, cabecera + 0.5, anchoCss - 1, altoCss - 1);

                // Pie.
                ctx.fillStyle = '#f5f2ec';
                ctx.fillRect(0, cabecera + altoCss, anchoCss, pie);
                ctx.fillStyle = '#64748b';
                ctx.font = "500 12px 'Instrument Sans', sans-serif";
                ctx.fillText('Displaysur · Plano del evento', 36, cabecera + altoCss + 31);
                ctx.textAlign = 'right';
                const cantidad = elementos.length;
                ctx.fillText(
                    `${cantidad} ${cantidad === 1 ? 'elemento' : 'elementos'} · Generado el ${fechaHoraArgentina()}`,
                    anchoCss - 36,
                    cabecera + altoCss + 31,
                );
                ctx.textAlign = 'left';

                const blob = await new Promise((resolve) => final.toBlob(resolve, 'image/png'));
                const dataUrl = final.toDataURL('image/png');

                return { dataUrl, blob, ancho: final.width, alto: final.height };
            } finally {
                if (stageOff) stageOff.destroy();
                contenedorOff.remove();
            }
        },

        async exportarPng() {
            if (this.exportando || !stage) return;
            this.exportando = true;

            try {
                const imagen = await this.generarImagen();
                const url = URL.createObjectURL(imagen.blob);
                const enlace = document.createElement('a');
                enlace.href = url;
                enlace.download = configInicial.archivo || 'plano.png';
                document.body.appendChild(enlace);
                enlace.click();
                enlace.remove();
                setTimeout(() => URL.revokeObjectURL(url), 2500);
                this.mostrarToast('Plano exportado como PNG.', 'exito');
            } catch (error) {
                console.error(error);
                this.mostrarToast('No se pudo exportar la imagen. Intentá de nuevo.', 'error');
            } finally {
                this.exportando = false;
            }
        },

        programarImpresion() {
            if (!stage) return;
            if (temporizadorImpresion) clearTimeout(temporizadorImpresion);
            temporizadorImpresion = setTimeout(async () => {
                if (!stage) return;
                try {
                    const imagen = await this.generarImagen();
                    this.urlImpresion = imagen.dataUrl;
                } catch (error) {
                    console.error(error);
                }
            }, 700);
        },

        async imprimir() {
            if (!stage) return;

            try {
                const imagen = await this.generarImagen();
                this.urlImpresion = imagen.dataUrl;
                await this.$nextTick();

                const img = this.$root.querySelector('#plano-impresion img');
                if (img && !img.complete) {
                    await new Promise((resolve) => {
                        img.addEventListener('load', resolve, { once: true });
                        img.addEventListener('error', resolve, { once: true });
                        setTimeout(resolve, 1500);
                    });
                }

                window.print();
            } catch (error) {
                console.error(error);
                this.mostrarToast('No se pudo preparar la impresión.', 'error');
            }
        },
    };
}


