import { useState, useEffect } from 'react';
import { useParams, Link, useNavigate } from 'react-router-dom';
import { getProject, voteProject, addComment, deleteComment } from '../utils/api';
import { useAuth } from '../hooks/useAuth';

function timeAgo(dateStr) {
  const diff = (Date.now() - new Date(dateStr)) / 1000;
  if (diff < 60) return 'just now';
  if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
  if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
  return `${Math.floor(diff / 86400)}d ago`;
}

export default function ProjectDetail() {
  const { slug } = useParams();
  const { user } = useAuth();
  const navigate = useNavigate();

  const [project, setProject] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [votes, setVotes] = useState(0);
  const [voted, setVoted] = useState(false);
  const [voteLoading, setVoteLoading] = useState(false);
  const [comment, setComment] = useState('');
  const [commentLoading, setCommentLoading] = useState(false);
  const [commentError, setCommentError] = useState('');

  useEffect(() => {
    setLoading(true);
    getProject(slug)
      .then(({ data }) => {
        setProject(data.data);
        setVotes(parseInt(data.data.vote_count) || 0);
        setVoted(data.data.has_voted || false);
      })
      .catch(() => setError('Project not found.'))
      .finally(() => setLoading(false));
  }, [slug]);

  const handleVote = async () => {
    if (!user) return navigate('/login');
    if (voteLoading) return;
    setVoteLoading(true);
    try {
      const { data } = await voteProject(slug);
      setVotes(data.data.count);
      setVoted(data.data.voted);
    } catch (e) {
      console.error(e);
    } finally {
      setVoteLoading(false);
    }
  };

  const handleComment = async (e) => {
    e.preventDefault();
    if (!user) return navigate('/login');
    setCommentError('');
    setCommentLoading(true);
    try {
      const { data } = await addComment(slug, comment);
      setProject(prev => ({
        ...prev,
        comments: [{ ...data.data, username: user.username }, ...(prev.comments || [])],
      }));
      setComment('');
    } catch (e) {
      setCommentError(e.response?.data?.error || 'Failed to post comment.');
    } finally {
      setCommentLoading(false);
    }
  };

  const handleDeleteComment = async (commentId) => {
    try {
      await deleteComment(commentId);
      setProject(prev => ({
        ...prev,
        comments: prev.comments.filter(c => c.id !== commentId),
      }));
    } catch (e) {
      console.error(e);
    }
  };

  if (loading) return <div className="loading-state">loading project...</div>;
  if (error) return <div className="error-state">{error}</div>;
  if (!project) return null;

  const tags = Array.isArray(project.tags) ? project.tags : [];
  const tagColors = Array.isArray(project.tag_colors) ? project.tag_colors : [];

  return (
    <div className="detail-page">
      <Link to="/" className="detail-back">← Back to projects</Link>

      <div className="detail-header">
        <h1 className="detail-title">{project.title}</h1>
        <button
          className={`vote-btn${voted ? ' voted' : ''}`}
          onClick={handleVote}
          disabled={voteLoading}
          style={{ fontSize: '0.85rem' }}
        >
          <span className="arrow">▲</span>
          <span>{votes}</span>
        </button>
      </div>

      <div className="detail-meta">
        <span>
          by{' '}
          <Link to={`/u/${project.username}`} style={{ color: 'var(--accent)' }}>
            @{project.username}
          </Link>
        </span>
        <span>·</span>
        <span>{project.views} views</span>
        <span>·</span>
        <span>{timeAgo(project.created_at)}</span>
      </div>

      {tags.length > 0 && (
        <div className="detail-tags">
          {tags.map((tag, i) => (
            <span
              key={tag}
              className="tag-chip"
              style={{ color: tagColors[i] || '#9898b0', borderColor: tagColors[i] || 'var(--border)' }}
            >
              {tag}
            </span>
          ))}
        </div>
      )}

      <div className="detail-links">
        {project.live_url && (
          <a href={project.live_url} target="_blank" rel="noreferrer" className="btn btn-primary">
            View Live ↗
          </a>
        )}
        {project.github_url && (
          <a href={project.github_url} target="_blank" rel="noreferrer" className="btn btn-ghost">
            GitHub →
          </a>
        )}
      </div>

      {project.thumbnail_url ? (
        <div className="detail-thumb">
          <img src={project.thumbnail_url} alt={project.title} />
        </div>
      ) : (
        <div className="detail-thumb">
          <div className="detail-thumb-placeholder">{project.title?.[0]}</div>
        </div>
      )}

      <p className="detail-description">{project.description}</p>

      {project.long_description && (
        <div className="detail-long">{project.long_description}</div>
      )}

      <hr className="detail-divider" />

      {/* Author */}
      <div className="author-card">
        <div className="author-avatar">{project.username?.[0]?.toUpperCase()}</div>
        <div className="author-info">
          <h3>
            <Link to={`/u/${project.username}`} style={{ color: 'var(--accent)' }}>
              @{project.username}
            </Link>
          </h3>
          {project.author_bio && <p>{project.author_bio}</p>}
          {project.author_github && (
            <a href={project.author_github} target="_blank" rel="noreferrer">
              GitHub Profile →
            </a>
          )}
        </div>
      </div>

      <hr className="detail-divider" />

      {/* Comments */}
      <div className="comments-section">
        <h2>
          // comments{' '}
          <span style={{ color: 'var(--text3)' }}>
            ({(project.comments || []).length})
          </span>
        </h2>

        {user ? (
          <form className="comment-form" onSubmit={handleComment}>
            {commentError && <div className="alert alert-error">{commentError}</div>}
            <textarea
              placeholder="Share your thoughts..."
              value={comment}
              onChange={(e) => setComment(e.target.value)}
              rows={3}
            />
            <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
              <button
                type="submit"
                className="btn btn-primary btn-sm"
                disabled={commentLoading || !comment.trim()}
              >
                {commentLoading ? 'Posting...' : 'Post Comment'}
              </button>
            </div>
          </form>
        ) : (
          <p style={{ color: 'var(--text3)', fontFamily: 'var(--mono)', fontSize: '0.85rem', marginBottom: '1.5rem' }}>
            <Link to="/login" style={{ color: 'var(--accent)' }}>Log in</Link> to leave a comment.
          </p>
        )}

        <div className="comment-list">
          {(project.comments || []).map((c) => (
            <div key={c.id} className="comment-item">
              <div className="comment-header">
                <div>
                  <span className="comment-author">@{c.username}</span>
                  <span className="comment-date" style={{ marginLeft: '0.75rem' }}>
                    {timeAgo(c.created_at)}
                  </span>
                </div>
                {user && user.id === c.user_id && (
                  <button
                    className="btn btn-ghost btn-sm"
                    onClick={() => handleDeleteComment(c.id)}
                    style={{ fontSize: '0.7rem', color: 'var(--accent2)' }}
                  >
                    Delete
                  </button>
                )}
              </div>
              <p className="comment-text">{c.content}</p>
            </div>
          ))}
          {(project.comments || []).length === 0 && (
            <p style={{ color: 'var(--text3)', fontFamily: 'var(--mono)', fontSize: '0.82rem' }}>
              // no comments yet. start the conversation!
            </p>
          )}
        </div>
      </div>
    </div>
  );
}
