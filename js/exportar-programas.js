// EXPORTAR A CSV
if (document.getElementById('btnExportar')) {
    document.getElementById('btnExportar').addEventListener('click', function () {
        const table = document.getElementById('programasTable');
        if (!table) return;

        let csv = [];

        // Obtener encabezados (solo Nombre y Estado, sin Acciones)
        const headers = ['Nombre del Programa', 'Estado'];
        csv.push(headers.join(','));

        // Obtener datos de cada fila
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const nombre = row.querySelector('td:nth-child(1)').textContent.trim();
            const estado = row.querySelector('td:nth-child(2)').textContent.trim();
            csv.push(`"${nombre}","${estado}"`);
        });

        // Crear archivo y descargar
        const csvContent = csv.join('\n');
        const blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);

        link.setAttribute('href', url);
        link.setAttribute('download', 'programas_' + new Date().toISOString().slice(0, 10) + '.csv');
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });
}
