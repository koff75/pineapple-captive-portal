// Détection d'appareils simplifiée pour portail captif
class DeviceDetector {
    constructor() {
        this.userAgent = navigator.userAgent;
        this.deviceInfo = this.detectDevice();
        this.applyBasicOptimizations();
    }

    detectDevice() {
        const device = {
            type: 'desktop',
            brand: 'unknown',
            os: 'unknown'
        };

        // Détection mobile/tablette
        if (/iPhone|iPad|iPod/.test(this.userAgent)) {
            device.type = /iPad/.test(this.userAgent) ? 'tablet' : 'mobile';
            device.brand = 'Apple';
            device.os = 'iOS';
        } else if (/Android/.test(this.userAgent)) {
            device.type = /Mobile/.test(this.userAgent) ? 'mobile' : 'tablet';
            device.brand = 'Android';
            device.os = 'Android';
        } else if (/Windows Phone/.test(this.userAgent)) {
            device.type = 'mobile';
            device.brand = 'Microsoft';
            device.os = 'Windows Phone';
        }

        return device;
    }

    applyBasicOptimizations() {
        // Appliquer une classe CSS basée sur le type d'appareil
        document.body.classList.add('device-' + this.deviceInfo.type);
        document.body.classList.add('brand-' + this.deviceInfo.brand.toLowerCase());
        
        // Optimisations pour mobiles
        if (this.deviceInfo.type === 'mobile') {
            // Empêcher le zoom sur les champs de saisie iOS
            if (this.deviceInfo.os === 'iOS') {
                const viewport = document.querySelector('meta[name="viewport"]');
                if (viewport) {
                    viewport.setAttribute('content', 'width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no');
                }
            }
        }
    }

    getDeviceInfo() {
        return this.deviceInfo;
    }
}

// Initialisation automatique
document.addEventListener('DOMContentLoaded', function() {
    window.deviceDetector = new DeviceDetector();
});

// Fonction globale pour compatibilité
function getDeviceInfo() {
    return window.deviceDetector ? window.deviceDetector.getDeviceInfo() : null;
} 