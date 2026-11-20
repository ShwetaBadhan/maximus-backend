import axios from 'axios'

const baseTag = document.querySelector('base')
const appBase = baseTag?.href ?? null

function resolveUrl(path) {
  return appBase ? new URL(path, appBase).href : `/${path}`
}

const api = axios.create({
  baseURL: resolveUrl('api/v1'),
  withCredentials: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

function readCookie(name) {
  const prefix = `${name}=`
  const cookie = document.cookie.split('; ').find((item) => item.startsWith(prefix))
  return cookie ? decodeURIComponent(cookie.slice(prefix.length)) : null
}

api.interceptors.request.use((config) => {
  const xsrfToken = readCookie('XSRF-TOKEN')

  if (xsrfToken) {
    config.headers['X-XSRF-TOKEN'] = xsrfToken
  }

  return config
})

export async function ensureCsrfCookie() {
  await axios.get(resolveUrl('sanctum/csrf-cookie'), { withCredentials: true })
}

export function getErrorMessage(error) {
  const response = error?.response

  if (!response) {
    return 'Unable to reach the server. Please check your connection and try again.'
  }

  if (response.data?.errors) {
    const firstError = Object.values(response.data.errors)[0]

    if (Array.isArray(firstError) && firstError.length > 0) {
      return firstError[0]
    }
  }

  return response.data?.message ?? 'Something went wrong. Please try again.'
}

export default api
