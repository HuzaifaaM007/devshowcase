import { useState, useEffect, useCallback } from 'react';
import { getProjects, getTags } from '../utils/api';
import ProjectCard from '../components/ProjectCard';

const SORTS = [
  { key: 'latest', label: 'Latest' },
  { key: 'popular', label: 'Most Voted' },
  { key: 'views', label: 'Most Viewed' },
];

export default function Home() {
  const [projects, setProjects] = useState([]);
  const [tags, setTags] = useState([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [sort, setSort] = useState('latest');
  const [activeTag, setActiveTag] = useState(null);
  const [search, setSearch] = useState('');
  const [searchInput, setSearchInput] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const fetchProjects = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const params = { page, sort };
      if (activeTag) params.tag = activeTag;
      if (search) params.search = search;
      const { data } = await getProjects(params);
      if (data.data?.projects) {
        // search result format
        setProjects(data.data.projects);
        setTotal(data.data.total);
      } else {
        setProjects(data.data);
        setTotal(data.pagination?.total || 0);
      }
    } catch (err) {
      setError('Failed to load projects.');
    } finally {
      setLoading(false);
    }
  }, [page, sort, activeTag, search]);

  useEffect(() => { fetchProjects(); }, [fetchProjects]);

  useEffect(() => {
    getTags().then(({ data }) => setTags(data.data || [])).catch(() => {});
  }, []);

  const handleSearch = (e) => {
    e.preventDefault();
    setSearch(searchInput);
    setPage(1);
    setActiveTag(null);
  };

  const handleTagClick = (tagName) => {
    setActiveTag(activeTag === tagName ? null : tagName);
    setPage(1);
    setSearch('');
    setSearchInput('');
  };

  const handleSort = (s) => {
    setSort(s);
    setPage(1);
  };

  const totalPages = Math.ceil(total / 12);

  return (
    <>
      <div className="hero">
        <p className="hero-eyebrow">// dev portfolio showcase</p>
        <h1 className="hero-title">
          Discover <em>real</em> projects<br />built by developers
        </h1>
        <p className="hero-sub">
          A community-driven gallery where devs share what they've built — vote, comment, get inspired.
        </p>
      </div>

      <div className="filters-bar">
        <div className="filter-group">
          {SORTS.map((s) => (
            <button
              key={s.key}
              className={`filter-btn${sort === s.key ? ' active' : ''}`}
              onClick={() => handleSort(s.key)}
            >
              {s.label}
            </button>
          ))}
        </div>

        <form className="search-wrap" onSubmit={handleSearch}>
          <input
            className="search-input"
            placeholder="// search projects..."
            value={searchInput}
            onChange={(e) => setSearchInput(e.target.value)}
          />
          <button type="submit" className="btn btn-ghost btn-sm">Go</button>
          {search && (
            <button
              type="button"
              className="btn btn-ghost btn-sm"
              onClick={() => { setSearch(''); setSearchInput(''); setPage(1); }}
            >
              ✕
            </button>
          )}
        </form>
      </div>

      {tags.length > 0 && (
        <div className="tags-row">
          {tags.slice(0, 16).map((tag) => (
            <span
              key={tag.id}
              className={`tag-chip${activeTag === tag.name ? ' active' : ''}`}
              style={{ color: tag.color }}
              onClick={() => handleTagClick(tag.name)}
            >
              {tag.name}
              <span style={{ opacity: 0.5, marginLeft: '3px', fontSize: '0.65rem' }}>
                {tag.project_count}
              </span>
            </span>
          ))}
        </div>
      )}

      {error && <div className="container"><div className="alert alert-error">{error}</div></div>}

      {loading ? (
        <div className="loading-state">loading projects...</div>
      ) : projects.length === 0 ? (
        <div className="empty-state">no projects found. be the first to submit one!</div>
      ) : (
        <div className="projects-grid">
          {projects.map((p) => (
            <ProjectCard key={p.id} project={p} onVoteUpdate={fetchProjects} />
          ))}
        </div>
      )}

      {!loading && totalPages > 1 && !search && (
        <div className="pagination">
          <button
            className="btn btn-ghost btn-sm"
            disabled={page === 1}
            onClick={() => setPage(p => p - 1)}
          >
            ← Prev
          </button>
          <span style={{ padding: '0.3rem 0.75rem', fontFamily: 'var(--mono)', fontSize: '0.8rem', color: 'var(--text3)' }}>
            {page} / {totalPages}
          </span>
          <button
            className="btn btn-ghost btn-sm"
            disabled={page === totalPages}
            onClick={() => setPage(p => p + 1)}
          >
            Next →
          </button>
        </div>
      )}
    </>
  );
}
