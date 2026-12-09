/*
 * GUÍA DE ESTUDIO DEL ARCHIVO
 * ARCHIVO: js/mapaOcosingo.js
 * PARA QUÉ SIRVE: Maneja el mapa y la ubicación de reportes.
 * QUÉ APRENDER AQUÍ: Eventos del navegador, geolocalización, mapa y validación de ubicación.
 */
(function (window, document) {
  'use strict';

  function rad(grados) {
    return grados * Math.PI / 180;
  }

  function distanciaKm(a, b) {
    const R = 6371.0088;
    const dLat = rad(Number(b.lat) - Number(a.lat));
    const dLng = rad(Number(b.lng) - Number(a.lng));
    const lat1 = rad(Number(a.lat));
    const lat2 = rad(Number(b.lat));
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) ** 2;
    return 2 * R * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
  }

  function escapeHtml(valor) {
    const div = document.createElement('div');
    div.textContent = valor == null ? '' : String(valor);
    return div.innerHTML;
  }

  class MapaOcosingoFormulario {
    constructor(config) {
      this.config = config;
      this.zona = config.zona;
      this.map = null;
      this.marker = null;
      this.actualizandoDireccion = false;
      this.busquedaEnCurso = false;
      this.elementos = {};
    }

    el(id) {
      return id ? document.getElementById(id) : null;
    }

    init() {
      if (!window.L) {
        this.estado('No fue posible cargar la biblioteca del mapa. Revisa la conexión a Internet.', 'error');
        return;
      }

      this.elementos = {
        map: this.el(this.config.mapId),
        direccion: this.el(this.config.direccionId),
        latitud: this.el(this.config.latitudId),
        longitud: this.el(this.config.longitudId),
        validada: this.el(this.config.validadaId),
        estado: this.el(this.config.estadoId),
        resultados: this.el(this.config.resultadosId),
        buscar: this.el(this.config.buscarId),
        buscarSecundario: this.el(this.config.buscarSecundarioId),
        ubicacion: this.el(this.config.ubicacionId),
        limpiar: this.el(this.config.limpiarId)
      };

      if (!this.elementos.map) return;

      const southWest = window.L.latLng(this.zona.bounds.south, this.zona.bounds.west);
      const northEast = window.L.latLng(this.zona.bounds.north, this.zona.bounds.east);
      const bounds = window.L.latLngBounds(southWest, northEast);

      this.map = window.L.map(this.elementos.map, {
        center: [this.zona.centro.lat, this.zona.centro.lng],
        zoom: 13,
        minZoom: 12,
        maxZoom: 19,
        maxBounds: bounds.pad(0.08),
        maxBoundsViscosity: 0.92,
        zoomControl: true
      });

      window.L.tileLayer(this.config.tileUrl, {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
      }).addTo(this.map);

      window.L.circle([this.zona.centro.lat, this.zona.centro.lng], {
        radius: Number(this.zona.radioKm) * 1000,
        weight: 2,
        opacity: 0.65,
        fillOpacity: 0.035,
        interactive: false
      }).addTo(this.map);

      this.map.on('click', (event) => {
        const punto = { lat: event.latlng.lat, lng: event.latlng.lng };
        if (!this.estaDentro(punto)) {
          this.avisoFueraZona();
          return;
        }
        this.colocarPunto(punto, null, true);
      });

      if (this.elementos.buscar) this.elementos.buscar.addEventListener('click', () => this.buscarDireccion());
      if (this.elementos.buscarSecundario) this.elementos.buscarSecundario.addEventListener('click', () => this.buscarDireccion());
      if (this.elementos.ubicacion) this.elementos.ubicacion.addEventListener('click', () => this.usarUbicacionActual());
      if (this.elementos.limpiar) this.elementos.limpiar.addEventListener('click', () => this.limpiar());

      if (this.elementos.direccion) {
        this.elementos.direccion.addEventListener('input', () => {
          if (!this.actualizandoDireccion && this.elementos.validada && this.elementos.validada.value === '1') {
            this.invalidar('La dirección cambió. Pulsa “Buscar dirección” o selecciona nuevamente el punto en el mapa.');
          }
        });
        this.elementos.direccion.addEventListener('keydown', (event) => {
          if (event.key === 'Enter') {
            event.preventDefault();
            this.buscarDireccion();
          }
        });
      }

      const latInicial = this.elementos.latitud ? Number(this.elementos.latitud.value) : NaN;
      const lngInicial = this.elementos.longitud ? Number(this.elementos.longitud.value) : NaN;
      if (Number.isFinite(latInicial) && Number.isFinite(lngInicial) && this.estaDentro({ lat: latInicial, lng: lngInicial })) {
        this.colocarPunto({ lat: latInicial, lng: lngInicial }, null, false);
        this.estado('Ubicación actual validada dentro de la zona de servicio.', 'ok');
      } else {
        this.estado('Escribe una dirección y pulsa “Buscar dirección”, usa tu ubicación o selecciona un punto en el mapa.');
      }

      setTimeout(() => this.map.invalidateSize(), 50);
    }

    estaDentro(punto) {
      return distanciaKm(this.zona.centro, punto) <= Number(this.zona.radioKm);
    }

    estado(mensaje, tipo) {
      if (!this.elementos.estado) return;
      this.elementos.estado.textContent = mensaje;
      this.elementos.estado.classList.remove('map-status-ok', 'map-status-error', 'map-status-loading');
      if (tipo === 'ok') this.elementos.estado.classList.add('map-status-ok');
      if (tipo === 'error') this.elementos.estado.classList.add('map-status-error');
      if (tipo === 'loading') this.elementos.estado.classList.add('map-status-loading');
    }

    avisoFueraZona() {
      this.estado('El punto está fuera de la zona permitida de SAP Ocosingo.', 'error');
      if (window.Swal) {
        window.Swal.fire({
          icon: 'warning',
          title: 'Fuera del área de servicio',
          text: 'Selecciona una ubicación dentro de la zona de Ocosingo.'
        });
      }
    }

    invalidar(mensaje) {
      if (this.elementos.latitud) this.elementos.latitud.value = '';
      if (this.elementos.longitud) this.elementos.longitud.value = '';
      if (this.elementos.validada) this.elementos.validada.value = '0';
      if (this.marker && this.map) {
        this.map.removeLayer(this.marker);
        this.marker = null;
      }
      if (mensaje) this.estado(mensaje);
    }

    limpiar() {
      if (this.elementos.direccion) this.elementos.direccion.value = '';
      this.invalidar('Ubicación eliminada. Escribe o selecciona una nueva dirección.');
      this.limpiarResultados();
      if (this.map) this.map.setView([this.zona.centro.lat, this.zona.centro.lng], 13);
    }

    limpiarResultados() {
      if (!this.elementos.resultados) return;
      this.elementos.resultados.innerHTML = '';
      this.elementos.resultados.classList.remove('is-visible');
    }

    async buscarDireccion() {
      const texto = this.elementos.direccion ? this.elementos.direccion.value.trim() : '';
      if (texto.length < 3) {
        if (window.Swal) window.Swal.fire({ icon: 'info', title: 'Escribe una dirección', text: 'Usa una calle, colonia, barrio o referencia de Ocosingo.' });
        return;
      }
      if (this.busquedaEnCurso) return;

      this.busquedaEnCurso = true;
      this.estado('Buscando coincidencias dentro de Ocosingo…', 'loading');
      this.limpiarResultados();
      this.deshabilitarBusqueda(true);

      try {
        const url = `${this.config.geocodingUrl}?accion=buscar&q=${encodeURIComponent(texto)}`;
        const respuesta = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
        const data = await respuesta.json();
        if (!respuesta.ok || !data.ok) throw new Error(data.mensaje || 'No fue posible buscar la dirección.');

        const resultados = Array.isArray(data.resultados) ? data.resultados : [];
        if (!resultados.length) {
          this.estado('No se encontró esa referencia dentro de la zona de Ocosingo. Puedes seleccionar el punto manualmente en el mapa.', 'error');
          return;
        }

        if (resultados.length === 1) {
          const r = resultados[0];
          this.colocarPunto({ lat: Number(r.lat), lng: Number(r.lng) }, r.direccion, false);
          this.estado('Dirección encontrada y validada dentro de Ocosingo.', 'ok');
          return;
        }

        this.mostrarResultados(resultados);
        this.estado('Encontramos varias coincidencias. Selecciona la dirección correcta.');
      } catch (error) {
        this.estado(error.message || 'El servicio de búsqueda no respondió. Puedes seleccionar el punto directamente en el mapa.', 'error');
      } finally {
        this.busquedaEnCurso = false;
        this.deshabilitarBusqueda(false);
      }
    }

    deshabilitarBusqueda(valor) {
      [this.elementos.buscar, this.elementos.buscarSecundario].forEach((boton) => {
        if (boton) boton.disabled = Boolean(valor);
      });
    }

    mostrarResultados(resultados) {
      if (!this.elementos.resultados) {
        const r = resultados[0];
        this.colocarPunto({ lat: Number(r.lat), lng: Number(r.lng) }, r.direccion, false);
        return;
      }

      const fragment = document.createDocumentFragment();
      resultados.forEach((r) => {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'map-search-result';
        boton.innerHTML = `<i class="fas fa-map-marker-alt" aria-hidden="true"></i><span>${escapeHtml(r.direccion)}</span>`;
        boton.addEventListener('click', () => {
          this.colocarPunto({ lat: Number(r.lat), lng: Number(r.lng) }, r.direccion, false);
          this.estado('Dirección seleccionada y validada dentro de Ocosingo.', 'ok');
          this.limpiarResultados();
        });
        fragment.appendChild(boton);
      });
      this.elementos.resultados.appendChild(fragment);
      this.elementos.resultados.classList.add('is-visible');
    }

    colocarPunto(punto, direccion, hacerReversa) {
      if (!this.estaDentro(punto)) {
        this.avisoFueraZona();
        return false;
      }

      if (!this.marker) {
        this.marker = window.L.marker([punto.lat, punto.lng], { draggable: true, title: 'Ubicación del reporte' }).addTo(this.map);
        this.marker.on('dragend', () => {
          const pos = this.marker.getLatLng();
          const nuevo = { lat: pos.lat, lng: pos.lng };
          if (!this.estaDentro(nuevo)) {
            this.avisoFueraZona();
            const latActual = Number(this.elementos.latitud.value);
            const lngActual = Number(this.elementos.longitud.value);
            if (Number.isFinite(latActual) && Number.isFinite(lngActual)) this.marker.setLatLng([latActual, lngActual]);
            return;
          }
          this.guardarCoordenadas(nuevo);
          this.reversa(nuevo);
        });
      } else {
        this.marker.setLatLng([punto.lat, punto.lng]);
      }

      this.map.setView([punto.lat, punto.lng], 17);
      this.guardarCoordenadas(punto);

      if (direccion) this.actualizarDireccion(direccion);
      if (hacerReversa) this.reversa(punto);
      else if (!direccion) this.estado('Punto seleccionado. Puedes conservar la dirección escrita como referencia.', 'ok');

      return true;
    }

    guardarCoordenadas(punto) {
      if (this.elementos.latitud) this.elementos.latitud.value = Number(punto.lat).toFixed(7);
      if (this.elementos.longitud) this.elementos.longitud.value = Number(punto.lng).toFixed(7);
      if (this.elementos.validada) this.elementos.validada.value = '1';
    }

    actualizarDireccion(direccion) {
      if (!this.elementos.direccion || !direccion) return;
      this.actualizandoDireccion = true;
      this.elementos.direccion.value = direccion;
      this.actualizandoDireccion = false;
    }

    async reversa(punto) {
      this.estado('Obteniendo una dirección legible para el punto…', 'loading');
      try {
        const url = `${this.config.geocodingUrl}?accion=reversa&lat=${encodeURIComponent(punto.lat)}&lng=${encodeURIComponent(punto.lng)}`;
        const respuesta = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
        const data = await respuesta.json();
        if (respuesta.ok && data.ok && data.resultado && data.resultado.direccion) {
          this.actualizarDireccion(data.resultado.direccion);
          this.estado('Punto seleccionado y convertido a una dirección legible.', 'ok');
        } else {
          this.estado('Punto validado. Conservamos la dirección o referencia escrita.', 'ok');
        }
      } catch (error) {
        this.estado('Punto validado. Conservamos la dirección o referencia escrita.', 'ok');
      }
    }

    usarUbicacionActual() {
      if (!navigator.geolocation) {
        if (window.Swal) window.Swal.fire({ icon: 'info', title: 'Ubicación no disponible', text: 'Este navegador no permite obtener la ubicación actual.' });
        return;
      }

      this.estado('Solicitando la ubicación del dispositivo…', 'loading');
      navigator.geolocation.getCurrentPosition(
        (pos) => {
          const punto = { lat: pos.coords.latitude, lng: pos.coords.longitude };
          if (!this.estaDentro(punto)) {
            this.avisoFueraZona();
            return;
          }
          this.colocarPunto(punto, null, true);
        },
        (error) => {
          const mensajes = {
            1: 'No se concedió permiso para usar la ubicación.',
            2: 'El dispositivo no pudo determinar la ubicación.',
            3: 'La solicitud de ubicación tardó demasiado.'
          };
          this.estado(mensajes[error.code] || 'No fue posible obtener la ubicación actual.', 'error');
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
      );
    }
  }

  class MapaOcosingoGeneral {
    constructor(config) {
      this.config = config;
      this.map = null;
      this.layer = null;
    }

    render(reportes) {
      const contenedor = document.getElementById(this.config.mapId);
      if (!contenedor || !window.L) return;

      if (this.map) {
        this.map.remove();
        this.map = null;
      }

      const z = this.config.zona;
      const boundsZona = window.L.latLngBounds(
        [z.bounds.south, z.bounds.west],
        [z.bounds.north, z.bounds.east]
      );

      this.map = window.L.map(contenedor, {
        center: [z.centro.lat, z.centro.lng],
        zoom: 13,
        minZoom: 12,
        maxZoom: 19,
        maxBounds: boundsZona.pad(0.08),
        maxBoundsViscosity: 0.92
      });

      window.L.tileLayer(this.config.tileUrl, {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
      }).addTo(this.map);

      window.L.circle([z.centro.lat, z.centro.lng], {
        radius: Number(z.radioKm) * 1000,
        weight: 2,
        opacity: 0.55,
        fillOpacity: 0.025,
        interactive: false
      }).addTo(this.map);

      const validos = (reportes || []).filter(r => Number.isFinite(Number(r.lat)) && Number.isFinite(Number(r.lng)));
      const bounds = [];
      validos.forEach((r) => {
        const marker = window.L.marker([Number(r.lat), Number(r.lng)], { title: `REP-${r.id}` }).addTo(this.map);
        const referencia = r.referencia ? `<small>${escapeHtml(r.referencia)}</small>` : '';
        marker.bindPopup(
          `<div class="map-info"><strong>REP-${Number(r.id)}</strong><span>${escapeHtml(r.tipo)}</span><small>${escapeHtml(r.cliente)}</small><small>${escapeHtml(r.domicilio)}</small>${referencia}<b>${escapeHtml(r.estado)}</b></div>`
        );
        bounds.push([Number(r.lat), Number(r.lng)]);
      });

      if (bounds.length === 1) this.map.setView(bounds[0], 17);
      else if (bounds.length > 1) this.map.fitBounds(bounds, { padding: [45, 45], maxZoom: 16 });

      setTimeout(() => this.map.invalidateSize(), 180);
    }
  }

  window.SAPMapa = {
    Formulario: MapaOcosingoFormulario,
    General: MapaOcosingoGeneral,
    distanciaKm
  };
})(window, document);
