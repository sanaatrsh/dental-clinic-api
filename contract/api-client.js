/**
 * Dental Clinic API — framework-agnostic ES module client.
 *
 * Vanilla JS (no dependencies). Works in the browser or any ESM environment.
 * Token is persisted to localStorage under `dental_api_token` and sent as a
 * Bearer header automatically. See API_CONTRACT.md and public/docs/openapi.json.
 *
 * Usage:
 *   import { DentalApi } from './api-client.js';
 *   const api = new DentalApi('http://localhost:8000');
 *   await api.login('admin@dental.clinic', 'password');
 *   const { data } = await api.patients.list({ search: 'سارة' });
 */

export class ApiError extends Error {
  /**
   * @param {number} status
   * @param {string} message
   * @param {Record<string, string[]>} [errors]
   */
  constructor(status, message, errors = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.errors = errors;
  }

  /** True for 422 validation failures. */
  get isValidation() {
    return this.status === 422;
  }

  /** True when the token is missing/expired. */
  get isUnauthenticated() {
    return this.status === 401;
  }
}

const TOKEN_KEY = 'dental_api_token';

export class DentalApi {
  /**
   * @param {string} [baseUrl] e.g. 'http://localhost:8000'
   * @param {{ token?: string, storage?: Storage|null }} [options]
   */
  constructor(baseUrl = 'http://localhost:8000', options = {}) {
    this.baseUrl = baseUrl.replace(/\/$/, '');
    this.prefix = '/api/v1';
    this.storage = options.storage === undefined
      ? (typeof localStorage !== 'undefined' ? localStorage : null)
      : options.storage;
    this.token = options.token || (this.storage ? this.storage.getItem(TOKEN_KEY) : null);

    this.patients = this._patients();
    this.treatments = this._treatments();
    this.payments = this._payments();
    this.labPayments = this._labPayments();
    this.teeth = this._teeth();
    this.appointments = this._appointments();
    this.plans = this._plans();
    this.analytics = this._analytics();
    this.settings = this._settings();
  }

  // ---- token management ----

  setToken(token) {
    this.token = token;
    if (this.storage) {
      token ? this.storage.setItem(TOKEN_KEY, token) : this.storage.removeItem(TOKEN_KEY);
    }
    return this;
  }

  isAuthenticated() {
    return Boolean(this.token);
  }

  // ---- core request helper ----

  /**
   * @param {string} method
   * @param {string} path  path after the /api/v1 prefix, e.g. '/patients'
   * @param {{ query?: Record<string, any>, body?: any, raw?: boolean }} [opts]
   */
  async request(method, path, opts = {}) {
    const url = new URL(this.baseUrl + this.prefix + path);
    if (opts.query) {
      for (const [k, v] of Object.entries(opts.query)) {
        if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, String(v));
      }
    }

    const headers = { Accept: 'application/json' };
    if (this.token) headers.Authorization = `Bearer ${this.token}`;

    const init = { method, headers };
    if (opts.raw instanceof FormData || opts.body instanceof FormData) {
      init.body = opts.body; // browser sets multipart boundary
    } else if (opts.body !== undefined) {
      headers['Content-Type'] = 'application/json';
      init.body = JSON.stringify(opts.body);
    }

    const res = await fetch(url.toString(), init);

    if (res.status === 204) return null;

    let payload = null;
    const text = await res.text();
    if (text) {
      try { payload = JSON.parse(text); } catch { payload = text; }
    }

    if (!res.ok) {
      const message = (payload && payload.message) || `Request failed (${res.status})`;
      const errors = (payload && payload.errors) || {};
      throw new ApiError(res.status, message, errors);
    }

    return payload;
  }

  // ---- auth ----

  async login(email, password, deviceName = 'web') {
    const data = await this.request('POST', '/login', {
      body: { email, password, device_name: deviceName },
    });
    this.setToken(data.token);
    return data; // { token, user }
  }

  me() {
    return this.request('GET', '/me');
  }

  async logout() {
    try { await this.request('POST', '/logout'); } finally { this.setToken(null); }
  }

  // ---- resource groups ----

  _patients() {
    return {
      list: (query = {}) => this.request('GET', '/patients', { query }),
      get: (id) => this.request('GET', `/patients/${id}`),
      create: (body) => this.request('POST', '/patients', { body }),
      update: (id, body) => this.request('PUT', `/patients/${id}`, { body }),
      delete: (id) => this.request('DELETE', `/patients/${id}`),
    };
  }

  _treatments() {
    return {
      list: (patientId) => this.request('GET', `/patients/${patientId}/treatments`),
      create: (patientId, body) => this.request('POST', `/patients/${patientId}/treatments`, { body }),
      get: (treatmentId) => this.request('GET', `/treatments/${treatmentId}`),
      update: (treatmentId, body) => this.request('PUT', `/treatments/${treatmentId}`, { body }),
      delete: (treatmentId) => this.request('DELETE', `/treatments/${treatmentId}`),
    };
  }

  _payments() {
    return {
      list: (patientId) => this.request('GET', `/patients/${patientId}/payments`),
      create: (patientId, body) => this.request('POST', `/patients/${patientId}/payments`, { body }),
      delete: (paymentId) => this.request('DELETE', `/payments/${paymentId}`),
    };
  }

  _labPayments() {
    return {
      list: (treatmentId) => this.request('GET', `/treatments/${treatmentId}/lab-payments`),
      create: (treatmentId, body) => this.request('POST', `/treatments/${treatmentId}/lab-payments`, { body }),
      delete: (labPaymentId) => this.request('DELETE', `/lab-payments/${labPaymentId}`),
    };
  }

  _teeth() {
    return {
      list: (patientId) => this.request('GET', `/patients/${patientId}/tooth-records`),
      // upsert a tooth's state; body = { tooth_number, state, notes? }
      set: (patientId, body) => this.request('POST', `/patients/${patientId}/tooth-records`, { body }),
      reset: (patientId, toothNumber) => this.request('DELETE', `/patients/${patientId}/tooth-records/${toothNumber}`),
    };
  }

  _appointments() {
    return {
      list: (query = {}) => this.request('GET', '/appointments', { query }),
      get: (id) => this.request('GET', `/appointments/${id}`),
      create: (body) => this.request('POST', '/appointments', { body }),
      update: (id, body) => this.request('PUT', `/appointments/${id}`, { body }),
      delete: (id) => this.request('DELETE', `/appointments/${id}`),
    };
  }

  _plans() {
    return {
      list: (query = {}) => this.request('GET', '/treatment-plans', { query }),
      get: (id) => this.request('GET', `/treatment-plans/${id}`),
      create: (body) => this.request('POST', '/treatment-plans', { body }),
      update: (id, body) => this.request('PUT', `/treatment-plans/${id}`, { body }),
      delete: (id) => this.request('DELETE', `/treatment-plans/${id}`),
    };
  }

  _analytics() {
    return {
      summary: () => this.request('GET', '/analytics/summary'),
    };
  }

  _settings() {
    return {
      get: () => this.request('GET', '/settings'),
      update: (body) => this.request('PUT', '/settings', { body }),
    };
  }

  // ---- import a frontend backup JSON ----

  /** @param {File} file  a backup .json file (multipart upload) */
  importFile(file) {
    const form = new FormData();
    form.append('file', file);
    return this.request('POST', '/import', { body: form });
  }

  /** @param {object} data  a parsed backup bundle object */
  importData(data) {
    return this.request('POST', '/import', { body: { data } });
  }
}

export default DentalApi;
