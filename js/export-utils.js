/**
 * ============================================
 * EXPORT UTILITIES - Global Export Functions
 * Excel/CSV + PDF Export for All Modules
 * ============================================
 */

const ExportUtils = {

    /**
     * ===== EXCEL/CSV EXPORTS =====
     */

    /**
     * Export DataTable to Excel
     * @param {string} tableId - ID of the DataTable
     * @param {string} filename - Name of the file (without extension)
     */
    toExcel(tableId, filename) {
        try {
            this.showLoading('Generando archivo Excel...');

            // Get DataTable instance
            const table = $('#' + tableId).DataTable();

            // Get all data (not just visible)
            const data = table.rows({ search: 'applied' }).data().toArray();
            const columns = table.settings()[0].aoColumns;

            // Create header row
            const headers = columns
                .filter(col => col.bVisible)
                .map(col => col.sTitle || '');

            // Create data rows
            const rows = data.map(row => {
                return columns
                    .filter(col => col.bVisible)
                    .map((col, idx) => {
                        let cellData = row[col.data] || row[idx] || '';
                        // Remove HTML tags
                        if (typeof cellData === 'string') {
                            cellData = cellData.replace(/<[^>]*>/g, '');
                        }
                        return cellData;
                    });
            });

            // Create worksheet
            const ws = XLSX.utils.aoa_to_sheet([headers, ...rows]);

            // Auto-size columns
            const colWidths = headers.map((header, i) => {
                const maxLength = Math.max(
                    header.length,
                    ...rows.map(row => String(row[i] || '').length)
                );
                return { wch: Math.min(maxLength + 2, 50) };
            });
            ws['!cols'] = colWidths;

            // Create workbook
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Datos');

            // Download
            XLSX.writeFile(wb, `${filename}-${this.getDate()}.xlsx`);

            this.hideLoading();
            this.showSuccess('Archivo Excel generado correctamente');

        } catch (error) {
            console.error('Error exporting to Excel:', error);
            this.hideLoading();
            this.showError('Error al generar el archivo Excel');
        }
    },

    /**
     * Export JSON data to Excel
     * @param {Array} data - Array of objects to export
     * @param {string} filename - Name of the file (without extension)
     * @param {string} sheetName - Name of the sheet (default: 'Datos')
     */
    jsonToExcel(data, filename, sheetName = 'Datos') {
        try {
            this.showLoading('Generando archivo Excel...');

            if (!data || data.length === 0) {
                this.hideLoading();
                this.showError('No hay datos para exportar');
                return;
            }

            // Create worksheet from JSON
            const ws = XLSX.utils.json_to_sheet(data);

            // Auto-size columns
            const cols = Object.keys(data[0]);
            ws['!cols'] = cols.map(key => {
                const maxLength = Math.max(
                    key.length,
                    ...data.map(row => String(row[key] || '').length)
                );
                return { wch: Math.min(maxLength + 2, 50) };
            });

            // Create workbook
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, sheetName);

            // Download
            XLSX.writeFile(wb, `${filename}-${this.getDate()}.xlsx`);

            this.hideLoading();
            this.showSuccess('Archivo Excel generado correctamente');

        } catch (error) {
            console.error('Error exporting JSON to Excel:', error);
            this.hideLoading();
            this.showError('Error al generar el archivo Excel');
        }
    },

    /**
     * ===== PDF EXPORTS =====
     */

    /**
     * Export table to PDF
     * @param {string} tableId - ID of the table element
     * @param {string} filename - Name of the file (without extension)
     * @param {string} title - Title for the PDF
     */
    async tableToPDF(tableId, filename, title) {
        try {
            this.showLoading('Generando archivo PDF...');

            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF('l', 'mm', 'a4'); // Landscape for tables

            // Add title
            pdf.setFontSize(16);
            pdf.setFont(undefined, 'bold');
            pdf.text(title, 20, 20);

            // Add date
            pdf.setFontSize(10);
            pdf.setFont(undefined, 'normal');
            pdf.text(`Generado: ${this.getDateTime()}`, 20, 28);

            // Capture table
            const table = document.getElementById(tableId);
            if (!table) {
                throw new Error('Tabla no encontrada');
            }

            const canvas = await html2canvas(table, {
                scale: 2,
                backgroundColor: '#ffffff'
            });

            const imgData = canvas.toDataURL('image/png');
            const imgWidth = 257; // A4 landscape width (297mm - margins)
            const imgHeight = (canvas.height * imgWidth) / canvas.width;

            // Add table image
            pdf.addImage(imgData, 'PNG', 20, 35, imgWidth, imgHeight);

            // Save
            pdf.save(`${filename}-${this.getDate()}.pdf`);

            this.hideLoading();
            this.showSuccess('Archivo PDF generado correctamente');

        } catch (error) {
            console.error('Error exporting to PDF:', error);
            this.hideLoading();
            this.showError('Error al generar el archivo PDF');
        }
    },

    /**
     * Export complete dashboard to PDF (stats + charts + table)
     * @param {Object} options - Configuration object
     * @param {string} options.title - Title of the document
     * @param {string} options.statsSelector - CSS selector for stats section
     * @param {Array} options.chartsIds - Array of chart canvas IDs
     * @param {string} options.tableId - ID of the table (optional)
     * @param {string} options.filename - Filename (without extension)
     */
    async dashboardToPDF(options) {
        try {
            this.showLoading('Generando reporte PDF completo...');

            const { jsPDF } = window.jspdf;
            const pdf = new jsPDF('p', 'mm', 'a4');
            let yOffset = 20;

            // Add title
            pdf.setFontSize(18);
            pdf.setFont(undefined, 'bold');
            pdf.text(options.title, 20, yOffset);
            yOffset += 10;

            // Add date
            pdf.setFontSize(10);
            pdf.setFont(undefined, 'normal');
            pdf.text(`Generado: ${this.getDateTime()}`, 20, yOffset);
            yOffset += 15;

            // Capture stats section if provided
            if (options.statsSelector) {
                const statsSection = document.querySelector(options.statsSelector);
                if (statsSection) {
                    const canvas = await html2canvas(statsSection, {
                        scale: 2,
                        backgroundColor: '#ffffff'
                    });
                    const imgData = canvas.toDataURL('image/png');
                    const imgWidth = 170;
                    const imgHeight = (canvas.height * imgWidth) / canvas.width;

                    pdf.addImage(imgData, 'PNG', 20, yOffset, imgWidth, imgHeight);
                    yOffset += imgHeight + 10;
                }
            }

            // Add charts
            if (options.chartsIds && options.chartsIds.length > 0) {
                for (let i = 0; i < options.chartsIds.length; i++) {
                    const chartId = options.chartsIds[i];
                    const canvas = document.getElementById(chartId);

                    if (canvas) {
                        // Check if new page is needed
                        if (yOffset > 240) {
                            pdf.addPage();
                            yOffset = 20;
                        }

                        // Add chart title
                        const chartTitle = canvas.parentElement.parentElement.querySelector('h3');
                        if (chartTitle) {
                            pdf.setFontSize(12);
                            pdf.setFont(undefined, 'bold');
                            pdf.text(chartTitle.textContent, 20, yOffset);
                            yOffset += 8;
                        }

                        // Add chart image
                        const imgData = canvas.toDataURL('image/png');
                        const imgWidth = 170;
                        const imgHeight = 100;

                        pdf.addImage(imgData, 'PNG', 20, yOffset, imgWidth, imgHeight);
                        yOffset += imgHeight + 10;
                    }
                }
            }

            // Add table if provided
            if (options.tableId) {
                pdf.addPage();

                const table = document.getElementById(options.tableId);
                if (table) {
                    const canvas = await html2canvas(table, {
                        scale: 2,
                        backgroundColor: '#ffffff'
                    });
                    const imgData = canvas.toDataURL('image/png');
                    const imgWidth = 170;
                    const imgHeight = (canvas.height * imgWidth) / canvas.width;

                    pdf.addImage(imgData, 'PNG', 20, 20, imgWidth, imgHeight);
                }
            }

            // Save
            pdf.save(`${options.filename}-${this.getDate()}.pdf`);

            this.hideLoading();
            this.showSuccess('Reporte PDF generado correctamente');

        } catch (error) {
            console.error('Error exporting dashboard to PDF:', error);
            this.hideLoading();
            this.showError('Error al generar el reporte PDF');
        }
    },

    /**
     * ===== HELPER FUNCTIONS =====
     */

    /**
     * Get current date in YYYY-MM-DD format
     */
    getDate() {
        return new Date().toISOString().split('T')[0];
    },

    /**
     * Get current date and time formatted
     */
    getDateTime() {
        const now = new Date();
        return now.toLocaleString('es-ES', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
    },

    /**
     * Show loading message
     */
    showLoading(message = 'Generando exportación...') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: message,
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }
    },

    /**
     * Hide loading message
     */
    hideLoading() {
        if (typeof Swal !== 'undefined') {
            Swal.close();
        }
    },

    /**
     * Show success message
     */
    showSuccess(message = 'Exportación completada') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: message,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        }
    },

    /**
     * Show error message
     */
    showError(message = 'Error al exportar') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4000,
                timerProgressBar: true
            });
        } else {
            alert(message);
        }
    }
};

// Make it globally available
window.ExportUtils = ExportUtils;
