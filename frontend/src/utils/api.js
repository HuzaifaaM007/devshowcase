import axios from 'axios';

const API = axios.create({
  baseURL: process.env.REACT_APP_API_URL || '/api',
  headers: { 'Content-Type': 'application/json' },
});

// Attach JWT token to every request
API.interceptors.request.use((config) => {
  const token = localStorage.getItem('ds_token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

// Auth
export const register = (data) => API.post('/auth/register', data);
export const login = (data) => API.post('/auth/login', data);
export const getMe = () => API.get('/auth/me');

// Projects
export const getProjects = (params) => API.get('/projects', { params });
export const getProject = (slug) => API.get(`/projects/${slug}`);
export const submitProject = (data) => API.post('/projects', data);

// Votes
export const voteProject = (slug) => API.post(`/projects/${slug}/vote`);

// Comments
export const addComment = (slug, content) =>
  API.post(`/projects/${slug}/comments`, { content });
export const deleteComment = (id) => API.delete(`/comments/${id}`);

// Tags
export const getTags = () => API.get('/tags');

// Users
export const getUser = (username) => API.get(`/users/${username}`);

export default API;
