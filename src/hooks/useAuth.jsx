import React, { createContext, useContext, useState, useEffect } from 'react';

const AuthContext = createContext();

export const ROLES = {
  MASTER: 1,
  SELLER: 2,
  CARPENTER: 3,
  ASSEMBLER: 4
};

const ROLE_NAMES = {
  [ROLES.MASTER]: 'Admin Master',
  [ROLES.SELLER]: 'Vendedor',
  [ROLES.CARPENTER]: 'Marceneiro',
  [ROLES.ASSEMBLER]: 'Montador'
};

// Define permissions for each role
const PERMISSIONS = {
  [ROLES.MASTER]: ['dashboard', 'projects', 'chat', 'cutting', 'budget'],
  [ROLES.SELLER]: ['dashboard', 'projects', 'chat', 'budget'],
  [ROLES.CARPENTER]: ['dashboard', 'cutting', 'production'],
  [ROLES.ASSEMBLER]: ['dashboard', '3d_viewer', 'qr_scan']
};

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(() => {
    const saved = localStorage.getItem('mr_user');
    return saved ? JSON.parse(saved) : {
      name: 'Admin Master',
      role: ROLES.MASTER,
      roleName: ROLE_NAMES[ROLES.MASTER]
    };
  });

  useEffect(() => {
    localStorage.setItem('mr_user', JSON.stringify(user));
  }, [user]);

  const switchRole = (roleId) => {
    setUser({
      name: ROLE_NAMES[roleId],
      role: parseInt(roleId),
      roleName: ROLE_NAMES[roleId]
    });
  };

  const canAccess = (resource) => {
    return PERMISSIONS[user.role]?.includes(resource) || user.role === ROLES.MASTER;
  };

  return (
    <AuthContext.Provider value={{ user, switchRole, canAccess }}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};
