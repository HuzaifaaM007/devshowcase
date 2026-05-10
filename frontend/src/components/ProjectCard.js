import { Link } from 'react-router-dom';
import { voteProject } from '../utils/api';
import { useState } from 'react';
import { useAuth } from '../hooks/useAuth';
import { useNavigate } from 'react-router-dom';

export default function ProjectCard({ project, onVoteUpdate }) {
  const { user } = useAuth();
  const navigate = useNavigate();
  const [votes, setVotes] = useState(parseInt(project.vote_count) || 0);
  const [voted, setVoted] = useState(project.has_voted);
  const [loading, setLoading] = useState(false);

  const handleVote = async (e) => {
    e.preventDefault();
    if (!user) return navigate('/login');
    if (loading) return;
    setLoading(true);
    try {
      const { data } = await voteProject(project.slug);
      setVotes(data.data.count);
      setVoted(data.data.voted);
      onVoteUpdate?.();
    } catch (err) {
      console.error(err);
    } finally {
      setLoading(false);
    }
  };

  const tags = Array.isArray(project.tags) ? project.tags : [];
  const tagColors = Array.isArray(project.tag_colors) ? project.tag_colors : [];
  const initial = project.title?.[0]?.toUpperCase() || '?';

  return (
    <article className="project-card">
      <div className="card-thumb">
        {project.thumbnail_url
          ? <img src={project.thumbnail_url} alt={project.title} />
          : <div className="card-thumb-placeholder">{initial}</div>
        }
      </div>

      <div className="card-body">
        <div className="card-header">
          <h3 className="card-title">
            <Link to={`/projects/${project.slug}`}>{project.title}</Link>
          </h3>
          <button
            className={`vote-btn${voted ? ' voted' : ''}`}
            onClick={handleVote}
            disabled={loading}
            title={voted ? 'Remove vote' : 'Upvote'}
          >
            <span className="arrow">▲</span>
            <span>{votes}</span>
          </button>
        </div>

        <p className="card-desc">{project.description}</p>

        {tags.length > 0 && (
          <div className="card-tags">
            {tags.slice(0, 4).map((tag, i) => (
              <span
                key={tag}
                className="tag-chip"
                style={{ color: tagColors[i] || '#9898b0', borderColor: 'transparent' }}
              >
                {tag}
              </span>
            ))}
          </div>
        )}
      </div>

      <div className="card-footer">
        <div className="card-author">
          <div className="card-author-avatar">{project.username?.[0]?.toUpperCase()}</div>
          <Link to={`/u/${project.username}`}>{project.username}</Link>
          <span>· {project.views || 0} views</span>
        </div>
        <div className="card-links">
          {project.live_url && (
            <a href={project.live_url} target="_blank" rel="noreferrer" className="card-link">
              Live ↗
            </a>
          )}
          {project.github_url && (
            <a href={project.github_url} target="_blank" rel="noreferrer" className="card-link">
              GitHub
            </a>
          )}
        </div>
      </div>
    </article>
  );
}
