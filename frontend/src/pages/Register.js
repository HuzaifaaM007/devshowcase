import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { register } from '../utils/api';
import { useAuth } from '../hooks/useAuth';

export default function Register() {
  const [form, setForm] = useState({ username: '', email: '', password: '', bio: '', github_url: '' });
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const { loginUser } = useAuth();
  const navigate = useNavigate();

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const { data } = await register(form);
      loginUser(data.data.token, data.data.user);
      navigate('/');
    } catch (err) {
      const errs = err.response?.data?.errors;
      setError(errs ? errs.join(' ') : err.response?.data?.error || 'Registration failed.');
    } finally {
      setLoading(false);
    }
  };

  const f = (field) => ({
    value: form[field],
    onChange: (e) => setForm({ ...form, [field]: e.target.value }),
  });

  return (
    <div className="auth-page">
      <div className="auth-box">
        <h1 className="auth-title">Join DevShowcase</h1>
        <p className="auth-sub">Create an account to share your projects with the world.</p>

        {error && <div className="alert alert-error">{error}</div>}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label className="form-label">Username *</label>
            <input placeholder="cooldev42" {...f('username')} required />
          </div>
          <div className="form-group">
            <label className="form-label">Email *</label>
            <input type="email" placeholder="you@example.com" {...f('email')} required />
          </div>
          <div className="form-group">
            <label className="form-label">Password *</label>
            <input type="password" placeholder="min. 6 characters" {...f('password')} required />
          </div>
          <div className="form-group">
            <label className="form-label">Bio <span className="form-hint">(optional)</span></label>
            <input placeholder="Full-stack dev from Islamabad..." {...f('bio')} />
          </div>
          <div className="form-group">
            <label className="form-label">GitHub URL <span className="form-hint">(optional)</span></label>
            <input type="url" placeholder="https://github.com/you" {...f('github_url')} />
          </div>

          <button
            type="submit"
            className="btn btn-primary"
            disabled={loading}
            style={{ width: '100%', justifyContent: 'center', marginTop: '0.5rem' }}
          >
            {loading ? 'Creating account...' : 'Create Account →'}
          </button>
        </form>

        <div className="auth-footer">
          Already have an account? <Link to="/login">Log in</Link>
        </div>
      </div>
    </div>
  );
}
