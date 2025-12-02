export class PostulantesAPI {
    constructor(apiUrl, ui) {
        this.apiUrl = apiUrl;
        this.ui = ui;
    }

    async makeRequest(data) {
        this.ui.showLoading();
        try {
            // Convertir el objeto data a formato x-www-form-urlencoded
            const formBody = Object.keys(data)
                .map(key => encodeURIComponent(key) + '=' + encodeURIComponent(data[key]))
                .join('&');

            const response = await fetch(this.apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formBody
            });

            if (!response.ok) {
                // Intentar parsear JSON de error para mostrar detalle
                let serverMessage = `HTTP error! status: ${response.status}`;
                try {
                    const errorJson = await response.json();
                    if (errorJson && (errorJson.error || errorJson.message)) {
                        serverMessage = errorJson.error || errorJson.message;
                    }
                } catch (_) {
                    try {
                        const errorText = await response.text();
                        if (errorText) serverMessage = errorText;
                    } catch (_) { }
                }
                throw new Error(serverMessage);
            }

            const result = await response.json();
            if (!result.success) {
                throw new Error(result.error || 'Error desconocido');
            }
            return result;
        } catch (error) {
            console.error('Error en la petición:', error);
            this.ui.showError(error.message);
            throw error;
        } finally {
            this.ui.hideLoading();
        }
    }
}
