import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { submitProject, getTags } from '../utils/api';
import { useAuth } from '../hooks/useAuth';

const COMMON_TAGS = [
  'React', 'Vue', 'Angular', 'Next.js', 'Node.js', 'PHP', 'Python',
  'Laravel', 'Django', 'MySQL', 'MongoDB', 'TypeScript', 'JavaScript',
  'Docker', 'Machine Learning', 'GraphQL', 'Tailwind CSS', 'Firebase',
];

export default function Submit() {
  const { user, loading: authLoading } = useAuth();
  const navigate = useNavigate();

  const [form, setForm] = useState({
    title: '',
    description: '',
    long_description: '',
    live_url: '',
    github_url: '',
    thumbnail_url: '',
  });
  const [tags, setTags] = useState([]);
  const [tagInput, setTagInput] = useState('');
  const [error, setError] = useState('');
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (!authLoading && !user) navigate('/login');
  }, [user, authLoading, navigate]);

  const handleChange = (e) => {
    setForm({ ...form, [e.target.name]: e.target.value });
  };

  const addTag = (tag) => {
    const cleaned = tag.trim();
    if (!cleaned || tags.includes(cleaned) || tags.length >= 8) return;
    setTags([...tags, cleaned]);
    setTagInput('');
  };

  const removeTag = (tag) => setTags(tags.filter((t) => t !== tag));

  const handleTagKeyDown = (e) => {
    if (e.key === 'Enter' || e.key === ',') {
      e.preventDefault();
      addTag(tagInput);
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setSubmitting(true);
    try {
      const { data } = await submitProject({ ...form, tags });
      navigate(`/projects/${data.data.slug}`);
    } catch (err) {
      const msg = err.response?.data?.error || 'Failed to submit project.';
      const errs = err.response?.data?.errors || [];
      setError(errs.length ? errs.join(', ') : msg);
    } finally {
      setSubmitting(false);
    }
  };

  if (authLoading) return <div className="loading-state">loading...</div>;

  return (
    <div className="submit-page">
      <h1 className="page-title">Submit your project</h1>
      <p className="page-sub">
        Share what you've built with the community. Good descriptions get more upvotes.
      </p>

      {error && <div className="alert alert-error">{error}</div>}

      <form onSubmit={handleSubmit}>
        <div className="form-group">
          <label className="form-label">Project Title *</label>
          <input
            name="title"
            placeholder="My Awesome App"
            value={form.title}
            onChange={handleChange}
            required
          />
        </div>

        <div className="form-group">
          <label className="form-label">Short Description * <span className="form-hint">(shown on cards)</span></label>
          <input
            name="description"
            placeholder="A one-liner that clearly explains what your project does..."
            value={form.description}
            onChange={handleChange}
            required
          />
        </div>

        <div className="form-group">
          <label className="form-label">Full Description <span className="form-hint">(optional — shown on detail page)</span></label>
          <textarea
            name="long_description"
            placeholder="Tell the story. What problem does it solve? What tech did you use? Any interesting challenges?"
            value={form.long_description}
            onChange={handleChange}
            rows={5}
          />
        </div>

        <div className="form-group">
          <label className="form-label">Tech Stack Tags</label>
          <div className="tags-input-wrap">
            {tags.map((t) => (
              <span key={t} className="tag-chip" style={{ color: 'var(--accent)', borderColor: 'var(--accent)', opacity: 1 }}>
                {t}
                <span onClick={() => removeTag(t)} title="Remove">×</span>
              </span>
            ))}
          </div>
          <input
            value={tagInput}
            onChange={(e) => setTagInput(e.target.value)}
            onKeyDown={handleTagKeyDown}
            placeholder="Type a tag and press Enter..."
            style={{ marginBottom: '0.5rem' }}
          />
          <div className="tag-suggestions">
            {COMMON_TAGS.filter((t) => !tags.includes(t)).slice(0, 12).map((t) => (
              <span key={t} className="tag-sug-chip" onClick={() => addTag(t)}>
                + {t}
              </span>
            ))}
          </div>
          <span className="form-hint">Up to 8 tags. Press Enter or comma to add.</span>
        </div>

        <div className="form-group">
          <label className="form-label">Live URL</label>
          <input
            name="live_url"
            type="url"
            placeholder="https://myproject.com"
            value={form.live_url}
            onChange={handleChange}
          />
        </div>

        <div className="form-group">
          <label className="form-label">GitHub URL</label>
          <input
            name="github_url"
            type="url"
            placeholder="https://github.com/you/project"
            value={form.github_url}
            onChange={handleChange}
          />
        </div>

        <div className="form-group">
          <label className="form-label">Thumbnail Image URL <span className="form-hint">(optional)</span></label>
          <input
            name="thumbnail_url"
            type="url"
            placeholder="https://i.imgur.com/yourimage.png"
            value={form.thumbnail_url}
            onChange={handleChange}
          />
          <span className="form-hint">
            Use an image hosting service like Imgur or Cloudinary. 16:9 ratio recommended.
          </span>
        </div>

        <button
          type="submit"
          className="btn btn-primary"
          disabled={submitting}
          style={{ width: '100%', justifyContent: 'center', padding: '0.75rem' }}
        >
          {submitting ? 'Submitting...' : 'Submit Project →'}
        </button>
      </form>
    </div>
  );
}
