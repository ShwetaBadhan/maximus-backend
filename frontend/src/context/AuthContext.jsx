import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import api, { ensureCsrfCookie } from '../lib/api'

const AuthContext = createContext(null)

const LEGACY_ALIASES = {
  'jobs.manage': ['jobs'],
  'candidates.manage': ['candidates'],
  'applications.manage': ['applications'],
  'interviews.manage': ['interviews'],
  'cms.manage': ['cms'],
  'admins.manage': ['users', 'roles', 'permissions'],
  'settings.manage': ['settings'],
}

function permissionGranted(permissions, permission) {
  if (permissions.includes(permission)) {
    return true
  }

  const module = permission.split('.')[0]

  return Object.entries(LEGACY_ALIASES).some(
    ([legacy, modules]) => permissions.includes(legacy) && modules.includes(module),
  )
}

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)

  const refreshUser = useCallback(async () => {
    try {
      const response = await api.get('/auth/user')
      setUser(response.data.data)
      return response.data.data
    } catch (error) {
      if (error?.response?.status === 401) {
        setUser(null)
        return null
      }

      throw error
    }
  }, [])

  useEffect(() => {
    let active = true

    refreshUser()
      .catch(() => {
        if (active) {
          setUser(null)
        }
      })
      .finally(() => {
        if (active) {
          setLoading(false)
        }
      })

    return () => {
      active = false
    }
  }, [refreshUser])

  const login = useCallback(async (credentials) => {
    await ensureCsrfCookie()
    const response = await api.post('/auth/login', credentials)
    setUser(response.data.data)

    return response.data
  }, [])

  const register = useCallback(async (payload) => {
    await ensureCsrfCookie()
    const response = await api.post('/auth/register', payload)

    return response.data
  }, [])

  const logout = useCallback(async () => {
    try {
      await api.post('/auth/logout')
    } finally {
      setUser(null)
    }
  }, [])

  const resendVerification = useCallback(async () => {
    const response = await api.post('/email/verification-notification')

    return response.data
  }, [])

  const hasPermission = useCallback(
    (permission) => {
      const permissions = user?.permissions ?? []
      return Array.isArray(permission)
        ? permission.some((item) => permissionGranted(permissions, item))
        : permissionGranted(permissions, permission)
    },
    [user],
  )

  const value = useMemo(
    () => ({
      user,
      loading,
      isAuthenticated: Boolean(user),
      login,
      register,
      logout,
      refreshUser,
      resendVerification,
      setUser,
      hasPermission,
    }),
    [user, loading, login, register, logout, refreshUser, resendVerification, hasPermission],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)

  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider')
  }

  return context
}
