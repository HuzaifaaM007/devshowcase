import { useState, useEffect } from 'react';
import { useParams, Link } from 'react-router-dom';
import { getUser } from '../utils/api';
import ProjectCard from '../components/ProjectCard';

export default function Profile() {
  const { username } = useParams();
  const [profile, setProfile] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    setLoading(true);
    getUser(username)
      .then(({ data }) => setProfile(data.data))
      .catch(() => setError('User not found.'))
      .finally(() => setLoading(false));
  }, [username]);

  if (loading) return <div className="loading-state">loading profile...</div>;
  if (error) return <div className="error-state">{error}</div>;
  if (!profile) return null;

  return (
    <div className="profile-page">
      <div className="profile-header">
        <div className="profile-avatar">{profile.username?.[0]?.toUpperCase()}</div>

        <div style={{ flex: 1 }}>
          <div className="profile-name">@{profile.username}</div>
          {profile.bio && <p className="profile-bio">{profile.bio}</p>}
          <div className="profile-links">
            {profile.github_url && (
              <a href={profile.github_url} target="_blank" rel="noreferrer">
                ⌥ GitHub
              </a>
            )}
            {profile.website_url && (
              <a href={profile.website_url} target="_blank" rel="noreferrer">
                ↗ Website
              </a>
            )}
          </div>
        </div>

        <div className="profile-stats">
          <div>
            <div className="stat-val">{profile.stats?.project_count || 0}</div>
            <div className="stat-label">Projects</div>
          </div>
          <div>
            <div className="stat-val">{profile.stats?.total_votes || 0}</div>
            <div className="stat-label">Votes</div>
          </div>
        </div>
      </div>

      <div className="profile-projects-title">
        // projects ({(profile.projects || []).length})
      </div>

      {(profile.projects || []).length === 0 ? (
        <p style={{ color: 'var(--text3)', fontFamily: 'var(--mono)', fontSize: '0.85rem' }}>
          No projects submitted yet.
        </p>
      ) : (
        <div className="profile-grid">
          {profile.projects.map((p) => (
            <ProjectCard key={p.id} project={p} />
          ))}
        </div>
      )}
    </div>
  );
}
