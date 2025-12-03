/**
 * export-utils.js
 * Utilidades estándar para exportación de reportes y notificaciones
 * Sistema de Admisión NOS
 */

// Configuración global de colores
const REPORT_COLORS = {
    orange: { main: "F97316", dark: "EA580C", light: "FED7AA", bg: "FFF7ED" },
    blue: { main: "3B82F6", dark: "2563EB", light: "DBEAFE", bg: "EFF6FF" },
    green: { main: "10B981", dark: "059669", light: "D1FAE5", bg: "ECFDF5" },
    purple: { main: "8B5CF6", dark: "7C3AED", light: "EDE9FE", bg: "F5F3FF" }
};

/**
 * Ajusta el brillo de un color HEX
 */
function adjustColor(color, amount) {
    const hex = color.replace('#', '');
    const r = Math.max(0, Math.min(255, parseInt(hex.substr(0, 2), 16) + amount));
    const g = Math.max(0, Math.min(255, parseInt(hex.substr(2, 2), 16) + amount));
    const b = Math.max(0, Math.min(255, parseInt(hex.substr(4, 2), 16) + amount));
    return `#${r.toString(16).padStart(2, '0')}${g.toString(16).padStart(2, '0')}${b.toString(16).padStart(2, '0')}`;
}

/**
 * Exportación Excel Profesional
 * @param {Array} data - Array de objetos con los datos
 * @param {Object} config - Configuración { titulo, subtitulo, columnas, nombreArchivo, colorTema }
 */
function exportarExcelProfesional(data, config) {
    if (!data || data.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Sin datos', text: 'No hay registros para exportar.' });
        return;
    }

    try {
        const wb = XLSX.utils.book_new();
        const fecha = new Date().toLocaleDateString('es-ES');
        const hora = new Date().toLocaleTimeString('es-ES');
        const tema = REPORT_COLORS[config.colorTema] || REPORT_COLORS.orange;

        // Crear worksheet con offset para encabezados
        const ws = XLSX.utils.json_to_sheet(data, { origin: 'A3' });

        // Agregar títulos
        XLSX.utils.sheet_add_aoa(ws, [
            [config.titulo.toUpperCase()],
            [`Generado: ${fecha} ${hora} | ${config.subtitulo || `Total: ${data.length} registros`}`]
        ], { origin: 'A1' });

        // Merge cells para títulos
        const numCols = Object.keys(data[0]).length;
        ws['!merges'] = [
            { s: { r: 0, c: 0 }, e: { r: 0, c: Math.max(numCols - 1, 3) } },
            { s: { r: 1, c: 0 }, e: { r: 1, c: Math.max(numCols - 1, 3) } }
        ];

        // Estilos
        const titleStyle = {
            font: { bold: true, sz: 14, color: { rgb: "FFFFFF" } },
            fill: { fgColor: { rgb: tema.main } },
            alignment: { horizontal: "center", vertical: "center" }
        };

        const subtitleStyle = {
            font: { italic: true, sz: 10 },
            fill: { fgColor: { rgb: tema.light } },
            alignment: { horizontal: "center", vertical: "center" }
        };

        const headerStyle = {
            font: { bold: true, color: { rgb: "FFFFFF" } },
            fill: { fgColor: { rgb: tema.dark } },
            alignment: { horizontal: "center", vertical: "center" },
            border: { top: { style: "thin" }, bottom: { style: "thin" }, left: { style: "thin" }, right: { style: "thin" } }
        };

        // Aplicar estilos a títulos
        if (!ws['A1']) ws['A1'] = { v: '' };
        ws['A1'].s = titleStyle;

        if (!ws['A2']) ws['A2'] = { v: '' };
        ws['A2'].s = subtitleStyle;

        // Aplicar estilos a encabezados (fila 3)
        for (let i = 0; i < numCols; i++) {
            const cellRef = XLSX.utils.encode_cell({ r: 2, c: i });
            if (ws[cellRef]) ws[cellRef].s = headerStyle;
        }

        // Aplicar estilos a datos (filas alternadas y bordes)
        const range = XLSX.utils.decode_range(ws['!ref']);
        for (let R = 3; R <= range.e.r; ++R) {
            const isEven = (R - 3) % 2 === 0;
            for (let C = 0; C <= range.e.c; ++C) {
                const cellRef = XLSX.utils.encode_cell({ r: R, c: C });
                if (!ws[cellRef]) continue;

                ws[cellRef].s = {
                    fill: { fgColor: { rgb: isEven ? "F9FAFB" : "FFFFFF" } },
                    border: { top: { style: "thin", color: { rgb: "D1D5DB" } }, bottom: { style: "thin", color: { rgb: "D1D5DB" } }, left: { style: "thin", color: { rgb: "D1D5DB" } }, right: { style: "thin", color: { rgb: "D1D5DB" } } },
                    alignment: { vertical: "center" } // Default alignment
                };

                // Centrar columnas específicas si se definen (ej. N°, Estado, DNI)
                // Esto es una mejora genérica: si el valor es corto o numérico pequeño, centrar
                if (String(ws[cellRef].v).length <= 5 || !isNaN(ws[cellRef].v)) {
                    ws[cellRef].s.alignment = { horizontal: "center", vertical: "center" };
                }
            }
        }

        // Configurar anchos de columna
        if (config.columnas) {
            ws['!cols'] = config.columnas;
        } else {
            // Auto-ancho básico
            ws['!cols'] = Array(numCols).fill({ wch: 20 });
        }

        // Filtros y congelación
        ws['!autofilter'] = { ref: `A3:${XLSX.utils.encode_cell({ r: range.e.r, c: numCols - 1 })}` };
        ws['!freeze'] = { xSplit: 0, ySplit: 3 };

        // Guardar archivo
        XLSX.utils.book_append_sheet(wb, ws, config.nombreHoja || 'Datos');
        const fileName = `${config.nombreArchivo}_${fecha.replace(/\//g, '-')}.xlsx`;
        XLSX.writeFile(wb, fileName);

        // Notificación
        Swal.fire({
            icon: 'success',
            title: '¡Excel Generado!',
            html: `Archivo: <b>${fileName}</b><br>Registros: ${data.length}`,
            timer: 3000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        });

    } catch (error) {
        console.error('Error exportando Excel:', error);
        Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo generar el archivo Excel.' });
    }
}

/**
 * Exportación PDF Profesional
 * @param {Array} data - Array de arrays para el cuerpo de la tabla
 * @param {Object} config - Configuración { titulo, subtitulo, encabezados, nombreArchivo, colorTema, orientation }
 */
function exportarPDFProfesional(data, config) {
    if (!data || data.length === 0) {
        Swal.fire({ icon: 'warning', title: 'Sin datos', text: 'No hay registros para exportar.' });
        return;
    }

    try {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ orientation: config.orientation || 'portrait' });
        const tema = REPORT_COLORS[config.colorTema] || REPORT_COLORS.orange;
        const pageWidth = doc.internal.pageSize.width;

        // Colores RGB para jsPDF
        const hexToRgb = (hex) => {
            const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            return result ? [parseInt(result[1], 16), parseInt(result[2], 16), parseInt(result[3], 16)] : [0, 0, 0];
        };
        const mainColor = hexToRgb(tema.main);
        const darkColor = hexToRgb(tema.dark);

        // Título
        doc.setFontSize(18);
        doc.setTextColor(...mainColor);
        doc.text(config.titulo.toUpperCase(), pageWidth / 2, 15, { align: 'center' });

        // Subtítulo
        doc.setFontSize(10);
        doc.setTextColor(100);
        const fecha = new Date().toLocaleDateString('es-ES');
        const hora = new Date().toLocaleTimeString('es-ES');
        doc.text(`Generado: ${fecha} ${hora} | ${config.subtitulo || ''}`, pageWidth / 2, 22, { align: 'center' });

        // Línea decorativa
        doc.setDrawColor(...mainColor);
        doc.setLineWidth(0.5);
        doc.line(20, 26, pageWidth - 20, 26);

        // Tabla
        doc.autoTable({
            head: [config.encabezados],
            body: data,
            startY: 32,
            theme: 'grid',
            headStyles: {
                fillColor: mainColor,
                textColor: [255, 255, 255],
                fontStyle: 'bold',
                halign: 'center'
            },
            alternateRowStyles: { fillColor: [249, 250, 251] },
            styles: {
                fontSize: 9,
                cellPadding: 3,
                overflow: 'linebreak'
            },
            margin: { left: 14, right: 14 }
        });

        // Pie de página
        const pageCount = doc.internal.getNumberOfPages();
        for (let i = 1; i <= pageCount; i++) {
            doc.setPage(i);
            doc.setFontSize(8);
            doc.setTextColor(150);
            doc.text(`Página ${i} de ${pageCount} - Sistema de Admisión NOS`, pageWidth / 2, doc.internal.pageSize.height - 10, { align: 'center' });
        }

        // Guardar
        const fileName = `${config.nombreArchivo}_${fecha.replace(/\//g, '-')}.pdf`;
        doc.save(fileName);

        // Notificación
        Swal.fire({
            icon: 'success',
            title: '¡PDF Generado!',
            html: `Archivo: <b>${fileName}</b>`,
            timer: 3000,
            showConfirmButton: false,
            toast: true,
            position: 'top-end'
        });

    } catch (error) {
        console.error('Error exportando PDF:', error);
        Swal.fire({ icon: 'error', title: 'Error', text: 'No se pudo generar el archivo PDF.' });
    }
}
