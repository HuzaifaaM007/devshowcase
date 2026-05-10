import { Link, NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../hooks/useAuth';

export default function Navbar() {
  const { user, logoutUser } = useAuth();
  const navigate = useNavigate();

  const handleLogout = () => {
    logoutUser();
    navigate('/');
  };

  return (
    <nav className="navbar">
      <div className="navbar-inner">
        <Link to="/" className="navbar-logo">
          <span>{'{ '}</span>dev<span>{'Showcase'}</span><span>{' }'}</span>
        </Link>

        <div className="navbar-links">
          <NavLink to="/" end className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}>
            Explore
          </NavLink>
          {user && (
            <NavLink to="/submit" className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`}>
              + Submit
            </NavLink>
          )}
        </div>

        <div className="navbar-actions">
          {user ? (
            <>
              <Link to={`/u/${user.username}`} className="nav-user">
                <div className="nav-avatar">{user.username?.[0]?.toUpperCase()}</div>
                <span style={{ color: 'var(--text2)', fontSize: '0.85rem' }}>
                  {user.username}
                </span>
              </Link>
              <button className="btn btn-ghost btn-sm" onClick={handleLogout}>
                Logout
              </button>
            </>
          ) : (
            <>
              <Link to="/login" className="btn btn-ghost btn-sm">Login</Link>
              <Link to="/register" className="btn btn-primary btn-sm">Sign Up</Link>
            </>
          )}
        </div>
      </div>
    </nav>
  );
}
