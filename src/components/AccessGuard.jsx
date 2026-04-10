import React from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '../hooks/useAuth';

const AccessGuard = ({ children, resource }) => {
  const { canAccess } = useAuth();
  const location = useLocation();

  if (!canAccess(resource)) {
    console.warn(`Access denied for resource: ${resource}`);
    return <Navigate to="/" state={{ from: location }} replace />;
  }

  return children;
};

export default AccessGuard;
