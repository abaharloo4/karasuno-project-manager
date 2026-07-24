interface WpApiSettings {
  root: string;
  nonce: string;
}

declare global {
  interface Window {
    wpApiSettings?: WpApiSettings;
    KarasunoConfig?: {
      version?: string;
      restUrl?: string;
      nonce?: string;
      currentUser?: {
        id: number;
        username: string;
        displayName: string;
        email: string;
        avatar: string;
      };
      locale?: string;
      isRtl?: boolean;
      loginUrl?: string;
      isPortalUser?: boolean;
    };
  }
}


export class ApiError extends Error {
  code: string;
  status: number;

  constructor(message: string, code: string, status: number) {
    super(message);
    this.name = 'ApiError';
    this.code = code;
    this.status = status;
  }
}

export const getApiConfig = () => {
  let root = window.KarasunoConfig?.restUrl || window.wpApiSettings?.root;
  let nonce = window.KarasunoConfig?.nonce || window.wpApiSettings?.nonce;

  if (typeof document !== 'undefined') {
    const rootEl = document.getElementById('karasuno-portal-root');
    if (rootEl) {
      if (!root && rootEl.dataset.restUrl) {
        root = rootEl.dataset.restUrl;
      }
      if (!nonce && rootEl.dataset.nonce) {
        nonce = rootEl.dataset.nonce;
      }
    }
  }

  if (!root) {
    root = '/wp-json/';
  }
  if (!nonce) {
    nonce = '';
  }

  return { root, nonce };
};

export const getRestEndpoint = (path: string): string => {
  const { root } = getApiConfig();
  const cleanPath = path.startsWith('/') ? path.substring(1) : path;
  const fullPath = cleanPath.startsWith('karasuno/v1/') ? cleanPath : `karasuno/v1/${cleanPath}`;

  if (root.includes('rest_route=')) {
    return root.endsWith('/') ? `${root}${fullPath}` : `${root}/${fullPath}`;
  }

  return root.endsWith('/') ? `${root}${fullPath}` : `${root}/${fullPath}`;
};

export async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
  const { nonce } = getApiConfig();
  const url = getRestEndpoint(path);

  const headers = new Headers(options.headers);
  headers.set('Content-Type', 'application/json');
  if (nonce) {
    headers.set('X-WP-Nonce', nonce);
  }

  const response = await fetch(url, {
    ...options,
    headers,
  });

  if (!response.ok) {
    let errorData;
    try {
      errorData = await response.json();
    } catch {
      errorData = { message: 'An unknown error occurred.', code: 'unknown_error' };
    }
    throw new ApiError(errorData.message || 'Error executing request', errorData.code || 'api_error', response.status);
  }

  if (response.status === 204) {
    return {} as T;
  }

  const json = await response.json();
  if (json && json.success === false) {
    throw new ApiError(json.message || 'Request failed', json.code || 'api_error', response.status);
  }
  if (json && json.data !== undefined) {
    return json.data as T;
  }
  return json as T;

}
