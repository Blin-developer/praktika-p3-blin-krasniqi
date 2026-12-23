import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { apiRequest } from '../api/client';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [token, setToken] = useState(() => localStorage.getItem('cbms_token'));
  const [loading, setLoading] = useState(Boolean(localStorage.getItem('cbms_token')));

  const loadCurrentUser = useCallback(async (activeToken) => {
    if (!activeToken) {
      setUser(null);
      setLoading(false);
      return;
    }

    try {
      const data = await apiRequest('/auth/me', { token: activeToken });
      setUser(data.user);
    } catch {
      localStorage.removeItem('cbms_token');
      setToken(null);
      setUser(null);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadCurrentUser(token);
  }, [token, loadCurrentUser]);

  const login = async (email, password) => {
    const data = await apiRequest('/auth/login', {
      method: 'POST',
      body: { email, password },
    });
    localStorage.setItem('cbms_token', data.token);
    setToken(data.token);
    setUser(data.user);
    return data.user;
  };

  const logout = async () => {
    try {
      if (token) {
        await apiRequest('/auth/logout', { method: 'POST', token });
      }
    } catch {
      // Ignore network errors on logout and clear local session anyway.
    } finally {
      localStorage.removeItem('cbms_token');
      setToken(null);
      setUser(null);
    }
  };

  const hasRole = (slug) => Boolean(user?.role_slugs?.includes(slug));
  const hasAnyRole = (slugs) => Boolean(user?.role_slugs?.some((slug) => slugs.includes(slug)));

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        loading,
        isAuthenticated: Boolean(user),
        login,
        logout,
        hasRole,
        hasAnyRole,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return ctx;
}
