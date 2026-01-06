/**
 * webrtc-adapter - Versão simplificada
 * Adaptador para padronizar APIs WebRTC entre navegadores
 */
(function(global) {
    'use strict';
    
    // Detectar navegador
    var browserDetails = {
        browser: null,
        version: null,
        supportsUnifiedPlan: true
    };
    
    // Detectar Chrome/Chromium
    if (typeof window !== 'undefined' && window.navigator) {
        var ua = window.navigator.userAgent;
        if (ua.indexOf('Chrome') !== -1 && ua.indexOf('Edge') === -1) {
            browserDetails.browser = 'chrome';
            var result = ua.match(/Chrom(e|ium)\/([0-9]+)\./);
            if (result && result.length >= 3) {
                browserDetails.version = parseInt(result[2], 10);
            }
        } 
        // Detectar Firefox
        else if (typeof InstallTrigger !== 'undefined') {
            browserDetails.browser = 'firefox';
            browserDetails.version = parseInt(ua.match(/Firefox\/([0-9]+)\./)[1], 10);
            browserDetails.supportsUnifiedPlan = browserDetails.version >= 59;
        } 
        // Detectar Safari
        else if (ua.indexOf('Safari') !== -1 && ua.indexOf('Chrome') === -1) {
            browserDetails.browser = 'safari';
            var result = ua.match(/Version\/([0-9]+)\./);
            if (result && result.length >= 2) {
                browserDetails.version = parseInt(result[1], 10);
            }
        } 
        // Detectar Edge (Chromium)
        else if (ua.indexOf('Edg/') !== -1) {
            browserDetails.browser = 'edge';
            var result = ua.match(/Edg\/([0-9]+)\./);
            if (result && result.length >= 2) {
                browserDetails.version = parseInt(result[1], 10);
            }
        }
    }
    
    // Polyfill para getDisplayMedia
    if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
        navigator.mediaDevices = navigator.mediaDevices || {};
        navigator.mediaDevices.getDisplayMedia = function(constraints) {
            if (navigator.getDisplayMedia) {
                return navigator.getDisplayMedia(constraints);
            } else if (navigator.webkitGetDisplayMedia) {
                return navigator.webkitGetDisplayMedia(constraints);
            } else if (navigator.mozGetDisplayMedia) {
                return navigator.mozGetDisplayMedia(constraints);
            }
            return Promise.reject(new Error('getDisplayMedia is not implemented'));
        };
    }
    
    // Polyfill para RTCPeerConnection
    var RTCPeerConnection = window.RTCPeerConnection || window.webkitRTCPeerConnection || window.mozRTCPeerConnection;
    
    if (RTCPeerConnection) {
        // Configuração padrão para navegadores antigos
        var originalRTCPC = RTCPeerConnection;
        RTCPeerConnection = function(config, constraints) {
            // Normalizar configuração para navegadores antigos
            if (browserDetails.browser === 'safari' || 
                (browserDetails.browser === 'firefox' && browserDetails.version < 59)) {
                if (config && config.sdpSemantics === 'unified-plan') {
                    delete config.sdpSemantics;
                }
            }
            
            return new originalRTCPC(config, constraints);
        };
        
        RTCPeerConnection.prototype = originalRTCPC.prototype;
        
        // Adicionar métodos ausentes
        ['generateCertificate', 'getDefaultIceServers'].forEach(function(method) {
            if (!RTCPeerConnection[method] && originalRTCPC[method]) {
                RTCPeerConnection[method] = originalRTCPC[method];
            }
        });
        
        window.RTCPeerConnection = RTCPeerConnection;
    }
    
    // Polyfill para RTCIceCandidate
    if (window.RTCIceCandidate) {
        var originalRTCIC = window.RTCIceCandidate;
        window.RTCIceCandidate = function(candidate) {
            // Normalizar candidate para navegadores antigos
            if (candidate && candidate.candidate && candidate.candidate.indexOf('typ ') === -1) {
                var parts = candidate.candidate.split(' ');
                if (parts.length >= 16) {
                    candidate.candidate = parts.slice(0, 10).join(' ') + ' typ ' + parts[10] + ' ' + parts.slice(11).join(' ');
                }
            }
            
            return new originalRTCIC(candidate);
        };
        window.RTCIceCandidate.prototype = originalRTCIC.prototype;
    }
    
    // Polyfill para addTrack/removeTrack
    if (RTCPeerConnection && !RTCPeerConnection.prototype.addTrack) {
        RTCPeerConnection.prototype.addTrack = function(track, stream) {
            if (!this._senders) {
                this._senders = [];
            }
            
            if (stream) {
                this.addStream(stream);
            }
            
            var sender = this._senders.find(function(s) {
                return s.track === track;
            });
            
            if (!sender) {
                sender = this.addStream(new MediaStream([track]));
                this._senders.push(sender);
            }
            
            return sender;
        };
        
        RTCPeerConnection.prototype.removeTrack = function(sender) {
            if (this._senders && this._senders.includes(sender)) {
                this._senders = this._senders.filter(function(s) {
                    return s !== sender;
                });
                
                if (this.removeStream) {
                    this.removeStream(sender.stream);
                }
            }
        };
    }
    
    // Polyfill para getStats
    if (RTCPeerConnection && (!RTCPeerConnection.prototype.getStats || browserDetails.browser === 'safari')) {
        var originalGetStats = RTCPeerConnection.prototype.getStats;
        RTCPeerConnection.prototype.getStats = function(selector, successCallback, failureCallback) {
            if (arguments.length === 0) {
                return originalGetStats.apply(this, arguments);
            }
            
            if (arguments.length === 1 && typeof selector === 'function') {
                return originalGetStats.apply(this, [null, selector, arguments[1]]);
            }
            
            return originalGetStats.apply(this, arguments);
        };
    }
    
    // Exportar informações do navegador
    global.webrtcBrowserDetails = browserDetails;
    
    // Exportar adapter API
    global.adapter = {
        browserDetails: browserDetails,
        disableLog: function() {},
        disableWarnings: function() {},
        enableLog: function() {},
        enableWarnings: function() {},
        log: function() {},
        warn: function() {},
        error: function() {},
        shimGetUserMedia: function() {},
        shimMediaStream: function() {},
        shimOnTrack: function() {},
        shimPeerConnection: function() {},
        shimGetStats: function() {},
        shimAddTrackRemoveTrack: function() {},
        shimRTCDataChannel: function() {}
    };
    
})(typeof window !== 'undefined' ? window : typeof self !== 'undefined' ? self : this);