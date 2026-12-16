import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Activity, ArrowRight, BarChart3, Check, ChevronDown, Database, FileCode2, History, LayoutDashboard, LogOut, Play, Plus, Send, ShieldCheck, Sparkles, Table2, WandSparkles } from 'lucide-react'
import { api, QueryRecord, Workspace } from './api'

type Result = { columns: string[]; rows: Record<string, unknown>[]; meta: { duration_ms: number; row_count: number } }

export default function App() {
  const qc = useQueryClient()
  const [token, setToken] = useState(localStorage.getItem('qp_token') || '')
  const [mode, setMode] = useState<'login' | 'register'>('login')
  const [name, setName] = useState('Demo User')
  const [email, setEmail] = useState('demo@example.com')
  const [password, setPassword] = useState('password12345')
  const [workspaceName, setWorkspaceName] = useState('My Analytics Workspace')
  const [workspace, setWorkspace] = useState<Workspace | null>(null)
  const [question, setQuestion] = useState('')
  const [activeQuery, setActiveQuery] = useState<QueryRecord | null>(null)
  const [sql, setSql] = useState('')
  const [result, setResult] = useState<Result | null>(null)
  const [error, setError] = useState('')
  const [tab, setTab] = useState<'query' | 'schema' | 'history'>('query')

  const workspaces = useQuery({
    queryKey: ['workspaces'], queryFn: async () => (await api.get<Workspace[]>('/workspaces')).data,
    enabled: !!token
  })
  useEffect(() => { if (!workspace && workspaces.data?.length) setWorkspace(workspaces.data[0]) }, [workspaces.data, workspace])

  const auth = useMutation({
    mutationFn: async () => {
      const path = mode === 'login' ? '/login' : '/register'
      const payload = mode === 'login' ? { email, password } : { name, email, password, password_confirmation: password }
      return (await api.post(path, payload)).data
    },
    onSuccess: data => { localStorage.setItem('qp_token', data.token); setToken(data.token); setError(''); qc.invalidateQueries({ queryKey: ['workspaces'] }) },
    onError: (e: any) => setError(e?.response?.data?.message || (mode === 'login' ? 'Login failed. Check credentials or create an account.' : 'Registration failed.'))
  })
  const createWorkspace = useMutation({
    mutationFn: async () => (await api.post('/workspaces', { name: workspaceName })).data,
    onSuccess: (w: Workspace) => { setWorkspace(w); qc.invalidateQueries({ queryKey: ['workspaces'] }); setError('') },
    onError: (e: any) => setError(e?.response?.data?.message || 'Could not create workspace.')
  })
  const ask = useMutation({
    mutationFn: async () => (await api.post(`/workspaces/${workspace?.id}/ask`, { question })).data.query as QueryRecord,
    onSuccess: q => { setActiveQuery(q); setSql(q.sql_query || ''); setResult(null); setQuestion(''); setError('') },
    onError: (e: any) => setError(e?.response?.data?.message || e?.response?.data?.errors?.question?.[0] || 'AI request failed.')
  })
  const execute = useMutation({
    mutationFn: async () => (await api.post(`/workspaces/${workspace?.id}/queries/${activeQuery?.id}/execute`, { sql })).data as Result,
    onSuccess: data => { setResult(data); setError('') },
    onError: (e: any) => setError(e?.response?.data?.message || e?.response?.data?.errors?.sql?.[0] || 'Query execution failed.')
  })
  const schema = useQuery({
    queryKey: ['schema', workspace?.id],
    queryFn: async () => (await api.get(`/workspaces/${workspace?.id}/schema`)).data.tables,
    enabled: !!token && !!workspace && tab === 'schema'
  })
  const history = useQuery({
    queryKey: ['history', workspace?.id],
    queryFn: async () => (await api.get(`/workspaces/${workspace?.id}/queries`)).data.data as QueryRecord[],
    enabled: !!token && !!workspace && tab === 'history'
  })

  const logout = async () => {
    try {
      if (token) await api.post('/logout')
    } catch {
      // Always clear the browser session, even when the API is unreachable.
    } finally {
      localStorage.removeItem('qp_token')
      setToken('')
      setWorkspace(null)
      setActiveQuery(null)
      setResult(null)
      setError('')
    }
  }

  useEffect(() => {
    const handleUnauthorized = () => {
      setToken('')
      setWorkspace(null)
      setActiveQuery(null)
      setResult(null)
      setError('Your session has expired. Please sign in again.')
    }
    window.addEventListener('qp:unauthorized', handleUnauthorized)
    return () => window.removeEventListener('qp:unauthorized', handleUnauthorized)
  }, [])

  if (!token) return <main className="login-wrap"><section className="login-card">
    <div className="brand-mark"><Database size={22}/></div><div className="eyebrow">AI-POWERED ANALYTICS</div>
    <h1>Ask your data<br/><span>anything.</span></h1>
    <p className="muted">Turn natural language into secure, explainable SQL analytics.</p>
    {mode === 'register' && <><label>Name</label><input value={name} onChange={e => setName(e.target.value)} /></>}
    <label>Email</label><input value={email} onChange={e => setEmail(e.target.value)} type="email"/>
    <label>Password</label><input value={password} onChange={e => setPassword(e.target.value)} type="password" onKeyDown={e => e.key === 'Enter' && auth.mutate()}/>
    {error && <div className="error">{error}</div>}
    <button className="primary full" onClick={() => auth.mutate()} disabled={auth.isPending}>{auth.isPending ? 'Working...' : mode === 'login' ? 'Sign in' : 'Create account'} <ArrowRight size={16}/></button>
    <p className="hint"><button className="link-btn" onClick={() => { setMode(mode === 'login' ? 'register' : 'login'); setError('') }}>{mode === 'login' ? 'Need an account? Register' : 'Already have an account? Sign in'}</button></p>
  </section></main>

  return <div className="app-shell">
    <aside className="sidebar">
      <div className="brand"><div className="brand-mark"><Database size={19}/></div><span>querypilot<span className="brand-ai">.ai</span></span></div>
      <div className="workspace-select"><span className="workspace-dot"/> {workspace?.name || 'Select workspace'} <ChevronDown size={14}/></div>
      <div className="side-label">WORKSPACE</div>
      <button className={tab === 'query' ? 'nav-item active' : 'nav-item'} onClick={() => setTab('query')}><Sparkles size={17}/> AI Query</button>
      <button className={tab === 'schema' ? 'nav-item active' : 'nav-item'} onClick={() => setTab('schema')}><Table2 size={17}/> Schema explorer</button>
      <button className={tab === 'history' ? 'nav-item active' : 'nav-item'} onClick={() => setTab('history')}><History size={17}/> Query history</button>
      <div className="side-label">MANAGE</div>
      <button className="nav-item" onClick={() => createWorkspace.mutate()} disabled={createWorkspace.isPending}><Plus size={17}/> {createWorkspace.isPending ? 'Creating...' : 'New workspace'}</button>
      <div className="sidebar-bottom"><div className="secure-note"><ShieldCheck size={16}/><span>Read-only query mode<br/><small>Protected execution</small></span></div><button className="nav-item" onClick={logout}><LogOut size={17}/> Sign out</button></div>
    </aside>

    <main className="main">
      <header className="topbar"><div><span className="breadcrumb">Workspace</span><span className="slash">/</span><b>{tab === 'query' ? 'AI Query' : tab === 'schema' ? 'Schema explorer' : 'Query history'}</b></div><div className="top-right"><span className="status"><i/> System ready</span><div className="avatar">QP</div></div></header>
      <div className="content">
        {error && <div className="error banner">{error}<button onClick={() => setError('')}>x</button></div>}
        {tab === 'query' && <>
          <div className="page-heading"><div><div className="eyebrow">QUERY WORKSPACE</div><h1>Good data starts with <span>good questions.</span></h1><p className="muted">Ask in plain English. QueryPilot builds a SQL proposal you can inspect before running.</p></div><div className="heading-icon"><WandSparkles size={25}/></div></div>
          {!workspace && <div className="panel"><h3>Create your first workspace</h3><input value={workspaceName} onChange={e => setWorkspaceName(e.target.value)} placeholder="Workspace name"/><button className="primary" onClick={() => createWorkspace.mutate()} disabled={createWorkspace.isPending || !workspaceName.trim()} style={{marginTop:12}}>{createWorkspace.isPending ? 'Creating...' : 'Create workspace'}</button></div>}
          <section className="ask-card">
            <div className="ask-title"><div className="ai-orb"><Sparkles size={18}/></div><div><b>Ask QueryPilot</b><small>Natural language to SQL</small></div><span className="powered">AI POWERED</span></div>
            <textarea value={question} onChange={e => setQuestion(e.target.value)} placeholder="e.g. Show total revenue by month for the last 6 months..." rows={3} onKeyDown={e => { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter' && workspace && question.trim() && !ask.isPending) ask.mutate() }}/>
            <div className="ask-footer"><span><Activity size={14}/> Uses your connected analytics schema</span><button className="primary" disabled={!workspace || !question.trim() || ask.isPending} onClick={() => ask.mutate()}>{ask.isPending ? 'Thinking...' : 'Generate query'} <Send size={15}/></button></div>
          </section>
          <div className="suggestions"><span>TRY ASKING</span>{['Show the 10 largest orders','Count customers by city','Monthly sales trend','Show products with lowest stock'].map(q => <button key={q} onClick={() => setQuestion(q)}>{q} <ArrowRight size={12}/></button>)}</div>
          {activeQuery && <section className="panel result-panel">
            <div className="panel-head"><div><div className="eyebrow">GENERATED SQL</div><h2>{activeQuery.question}</h2></div><span className="draft-pill">{activeQuery.status}</span></div>
            <p className="muted">{activeQuery.explanation}</p>
            <textarea className="sql-editor" value={sql} onChange={e => setSql(e.target.value)} rows={7} spellCheck={false}/>
            <div className="sql-actions"><span><ShieldCheck size={14}/> SELECT-only validation is applied on the server</span><button className="primary" disabled={execute.isPending || !sql.trim() || !activeQuery} onClick={() => execute.mutate()}><Play size={14}/>{execute.isPending ? 'Running...' : 'Validate & run'}</button></div>
          </section>}
          {result && <section className="panel"><div className="panel-head"><div><div className="eyebrow">QUERY RESULTS</div><h2>Result preview</h2></div><span className="success-pill"><Check size={13}/> Completed</span></div><div className="metrics"><div><small>Rows returned</small><b>{result.meta.row_count}</b></div><div><small>Execution time</small><b>{result.meta.duration_ms} ms</b></div></div><div className="table-scroll"><table><thead><tr>{result.columns.map(c => <th key={c}>{c}</th>)}</tr></thead><tbody>{result.rows.map((r,i)=><tr key={i}>{result.columns.map(c=><td key={c}>{String(r[c] ?? '-')}</td>)}</tr>)}</tbody></table></div></section>}
        </>}
        {tab === 'schema' && <><div className="page-heading"><div><div className="eyebrow">DATA CATALOG</div><h1>Schema <span>explorer.</span></h1><p className="muted">Discover available tables and columns in your configured analytics database.</p></div><div className="heading-icon"><Database size={25}/></div></div>{schema.isLoading ? <div className="panel">Loading schema...</div> : <div className="schema-grid">{(schema.data || []).map((t:any)=><div className="panel schema-card" key={t.table}><div className="schema-title"><Table2 size={17}/><b>{t.table}</b><span>{t.type}</span></div>{t.columns.map((c:any)=><div className="column-row" key={c.name}><span>{c.name}</span><small>{c.type}{c.key ? ` / ${c.key}` : ''}</small></div>)}</div>)}</div>}</>}
        {tab === 'history' && <><div className="page-heading"><div><div className="eyebrow">RECENT ACTIVITY</div><h1>Query <span>history.</span></h1><p className="muted">Review previously generated queries.</p></div><div className="heading-icon"><History size={25}/></div></div><div className="panel history-list">{(history.data || []).length ? (history.data || []).map(q=><button key={q.id} onClick={()=>{setActiveQuery(q);setSql(q.sql_query || '');setResult(null);setTab('query')}}><div><b>{q.question}</b><small>{q.created_at || 'Saved query'}</small></div><span className="draft-pill">{q.status}</span></button>) : <div className="muted">No queries yet.</div>}</div></>}
      </div>
    </main>
  </div>
}
