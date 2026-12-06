import { useEffect, useState } from 'react'
import './App.css'

const API = '/api/'

async function request(path, options = {}) {
  const response = await fetch(API + path, {
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json' },
    ...options,
  })

  const data = await response.json().catch(() => ({}))

  if (!response.ok || data.success === false) {
  throw new Error(data.message || data.error || `Request failed (${response.status})` )

}
  return data
}

const get = (path) => request(path)
const post = (path, body) => request(path, {
  method: 'POST',
  body: JSON.stringify(body),
})
const put = (path, body) => request(path, {
  method: 'PUT',
  body: JSON.stringify(body),
})
const del = (path) => request(path, { method: 'DELETE' })

const menu = [
  { id: 'dashboard', icon: '◫', label: 'Dashboard' },
  { id: 'appointments', icon: '▣', label: 'Appointments' },
  { id: 'mothers', icon: '♡', label: 'Mother Records' },
  { id: 'midwives', icon: '✚', label: 'Midwives' },
  { id: 'schedules', icon: '◷', label: 'Midwife Schedules' },
  { id: 'visits', icon: '♥', label: 'Prenatal Visits' },
  { id: 'barangays', icon: '⌂', label: 'Barangays' },
]

const titles = {
  dashboard: 'Dashboard',
  appointments: 'Appointment Management',
  mothers: 'Mother Records',
  midwives: 'Midwife Directory',
  schedules: 'Midwife Schedules',
  visits: 'Prenatal Visits',
  barangays: 'Barangay Records',
}

const emptyForms = {
  appointments: {
    midwife_id: '',
    appointment_date: '',
    appointment_time: '',
  },
  mothers: {
    full_name: '',
    age: '',
    address: '',
    barangay_id: '',
    contact_number: '',
    expected_delivery_date: '',
  },
  schedules: {
    midwife_id: '',
    schedule_date: '',
    start_time: '',
    end_time: '',
    status: 'available',
  },
  visits: {
    mother_id: '',
    appointment_id: '',
    visit_date: '',
    weight: '',
    blood_pressure: '',
    remarks: '',
    status: 'completed',
  },
  barangays: {
    barangay_name: '',
  },
}

const today = new Date().toISOString().slice(0, 10)

function dateLabel(value) {
  if (!value) return '—'
  return new Date(value + 'T00:00:00').toLocaleDateString('en-PH', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  })
}

function timeLabel(value) {
  if (!value) return '—'
  return value.slice(0, 5)
}

function Status({ value }) {
  return <span className={`status ${String(value || '').toLowerCase()}`}>
    {value || 'Unknown'}
  </span>
}
const iconPaths = {
  dashboard: <><rect x="3" y="3" width="7" height="9" rx="1.5" /><rect x="14" y="3" width="7" height="5" rx="1.5" /><rect x="14" y="12" width="7" height="9" rx="1.5" /><rect x="3" y="16" width="7" height="5" rx="1.5" /></>,
  calendar: <><rect x="3" y="4" width="18" height="18" rx="2" /><line x1="16" y1="2" x2="16" y2="6" /><line x1="8" y1="2" x2="8" y2="6" /><line x1="3" y1="10" x2="21" y2="10" /></>,
  heart: <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.3l7.8-7.8 1-1.1a5.5 5.5 0 0 0 0-7.8z" />,
  plus: <><line x1="12" y1="5" x2="12" y2="19" /><line x1="5" y1="12" x2="19" y2="12" /></>,
  clock: <><circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" /></>,
  activity: <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />,
  home: <><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" /><polyline points="9 22 9 12 15 12 15 22" /></>,
  logout: <><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /><polyline points="16 17 21 12 16 7" /><line x1="21" y1="12" x2="9" y2="12" /></>,
  alert: <><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" /><line x1="12" y1="9" x2="12" y2="13" /><line x1="12" y1="17" x2="12.01" y2="17" /></>,
  check: <polyline points="20 6 9 17 4 12" />,
}

function Icon({ name, size = 20, strokeWidth = 2 }) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="none"
      stroke="currentColor" strokeWidth={strokeWidth}
      strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {iconPaths[name]}
    </svg>
  )
}
const demoAccounts = [
  { name: 'Admin', role: 'Administrator', username: 'admin', password: 'password' },
  { name: 'Maria', role: 'Mother', username: 'maria', password: 'password' },
  { name: 'Midwife 1', role: 'Midwife', username: 'midwife1', password: 'password' },
  { name: 'BHW 1', role: 'BHW', username: 'bhw1', password: 'password' },
]

function EyeIcon({ off }) {
  return (
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
      strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
      <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z" />
      <circle cx="12" cy="12" r="3" />
      {off && <line x1="3" y1="3" x2="21" y2="21" />}
    </svg>
  )
}

function Login({ onLogin }) {
  const [username, setUsername] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)

  async function submit(e) {
    e.preventDefault()
    setLoading(true)
    setError('')

    try {
      const result = await post('users.php?action=login', {
        username,
        password,
      })
      onLogin(result.user)
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  return (
    <main className="login-page">
      <section className="login-card">
        <div className="brand-mark">✚</div>
        <h1>Ina<span>Care</span></h1>
        <p className="login-subtitle">Prenatal Checkup Scheduler</p>

        <div className="welcome-text">
          <h2>Welcome back!</h2>
          <p>Sign in to manage your prenatal healthcare services.</p>
        </div>

        <form onSubmit={submit}>
          <label>Username</label>
          <input
            value={username}
            onChange={e => setUsername(e.target.value)}
            placeholder="Enter your username"
            required
          />

          <label>Password</label>
<div className="password-field">
  <input
    type={showPassword ? 'text' : 'password'}
    value={password}
    onChange={e => setPassword(e.target.value)}
    placeholder="Enter your password"
    required
  />
  <button
    type="button"
    className="eye-btn"
    onClick={() => setShowPassword(v => !v)}
    aria-label={showPassword ? 'Hide password' : 'Show password'}
  >
    <EyeIcon off={!showPassword} />
  </button>
</div>
        

          {error && <div className="alert error">{error}</div>}

          <button className="primary-btn full-btn" disabled={loading}>
            {loading ? 'Signing in...' : 'Sign In →'}
          </button>
        </form>

        <p className="login-footer">
          Your health and your baby's well-being matter.
        </p>
      <div className="demo-accounts">
          <div className="demo-header">
            <strong>Demo accounts</strong>
            <span>For presentation</span>
          </div>
          <div className="demo-list">
            {demoAccounts.map(acc => (
              <div
                className="demo-item"
                key={acc.username}
                onClick={() => {
                  setUsername(acc.username)
                  setPassword(acc.password)
                }}
              >
                <div className="demo-avatar">{acc.name[0]}</div>
                <div>
                  <div className="demo-name">{acc.name} · {acc.role}</div>
                  <div className="demo-cred">
                    User: <code>{acc.username}</code> · Pass: <code>{acc.password}</code>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>
      <div className="login-decoration">
        <div className="decoration-circle">♡</div>
        <h2>Caring for mothers,<br />one appointment at a time.</h2>
        <p>Making prenatal healthcare more accessible and convenient for every mother.</p>
      </div>
    </main>
  )
}

function App() {
  const [user, setUser] = useState(null)
  const [page, setPage] = useState('dashboard')
  const [data, setData] = useState({
    appointments: [],
    mothers: [],
    midwives: [],
    schedules: [],
    visits: [],
    barangays: [],
  })
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [notice, setNotice] = useState('')
  const [form, setForm] = useState({})
  const [editing, setEditing] = useState(null)
  const [saving, setSaving] = useState(false)
  const [search, setSearch] = useState('')
  const [showForm, setShowForm] = useState(false)
  const [menuOpen, setMenuOpen] = useState(false)
       

  useEffect(() => {                                       
    document.body.classList.toggle('menu-open', menuOpen)
    return () => document.body.classList.remove('menu-open')
  }, [menuOpen])

                               

  const role = user?.role
  const isAdmin = role === 'admin'
  const isMother = role === 'mother'
  const isBhw = role === 'bhw'
  const isMidwife = role === 'midwife'

  const canAdd = {
    appointments: isMother,
    mothers: isAdmin || isBhw || isMother,
    schedules: isAdmin || isMidwife,
    visits: isBhw || isMidwife,
    barangays: isAdmin,
  }

  async function loadData() {
    setError('')

    try {
      const requests = await Promise.all([
        get('appointments.php'),
        get('mothers.php'),
        get('midwives.php'),
        get('midwife_schedules.php'),
        get('visits.php'),
        get('barangays.php'),
      ])

      setData({
        appointments: requests[0].data || [],
        mothers: requests[1].data || [],
        midwives: requests[2].data || [],
        schedules: requests[3].data || [],
        visits: requests[4].data || [],
        barangays: requests[5].data || [],
      })
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    async function checkSession() {
      try {
        const result = await get('users.php?action=me')
        setUser(result.user)
      } catch {
        setUser(null)
      } finally {
        setLoading(false)
      }
    }
    checkSession()
  }, [])

  useEffect(() => {
    if (user) {
      setLoading(true)
      loadData()
    }
  }, [user])

  async function logout() {
    try {
      await post('users.php?action=logout', {})
    } catch {
      // Return to login even if the logout request fails.
    }
    setUser(null)
    setPage('dashboard')
    setMenuOpen(false)
  }

  function openForm(section, item = null) {
    setEditing(item)
    setForm(item ? { ...item } : { ...emptyForms[section] })
    setShowForm(true)
    setNotice('')
  }

  function closeForm() {
    setShowForm(false)
    setEditing(null)
    setForm({})
  }

  function changeField(key, value) {
    setForm(old => ({ ...old, [key]: value }))
  }

  async function saveForm(e) {
    e.preventDefault()
    setSaving(true)
    setError('')
    setNotice('')

    try {
      const f = { ...form }

      if (page === 'appointments') {
        if (isMother) {
          await post('appointments.php', {
            midwife_id: Number(f.midwife_id),
            appointment_date: f.appointment_date,
            appointment_time: f.appointment_time,
          })
        }
      }

      if (page === 'mothers') {
        if (isMother && !editing) {
          await post('mothers.php', f)
        } else if (isAdmin || isBhw) {
          if (editing) {
            await put('mothers.php', {
              mother_id: editing.mother_id,
              ...f,
            })
          } else {
            await post('mothers.php', f)
          }
        }
      }

      if (page === 'schedules') {
        const body = {
          midwife_id: Number(f.midwife_id),
          schedule_date: f.schedule_date,
          start_time: f.start_time,
          end_time: f.end_time,
          status: f.status,
        }

        if (editing) {
          await put('midwife_schedules.php', {
            schedule_id: editing.schedule_id,
            ...body,
          })
        } else {
          await post('midwife_schedules.php', body)
        }
      }

      if (page === 'visits') {
        const body = {
          mother_id: Number(f.mother_id),
          visit_date: f.visit_date,
          appointment_id: f.appointment_id ? Number(f.appointment_id) : null,
          weight: f.weight || null,
          blood_pressure: f.blood_pressure || null,
          remarks: f.remarks || null,
          status: f.status,
        }
        await post('visits.php', body)
      }

      if (page === 'barangays') {
        if (editing) {
          await put('barangays.php', {
            barangay_id: editing.barangay_id,
            barangay_name: f.barangay_name,
          })
        } else {
          await post('barangays.php', {
            barangay_name: f.barangay_name,
          })
        }
      }

      closeForm()
      setNotice('Information saved successfully.')
      await loadData()
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  async function updateAppointment(id, status) {
    if (!window.confirm(`Are you sure you want to ${status} this appointment?`)) return

    try {
      await put('appointments.php', {
        appointment_id: id,
        status,
      })
      setNotice('Appointment updated successfully.')
      await loadData()
    } catch (err) {
      setError(err.message)
    }
  }

  async function deleteSchedule(id) {
    if (!window.confirm('Delete this schedule?')) return

    try {
      await del(`midwife_schedules.php?id=${id}`)
      setNotice('Schedule deleted successfully.')
      await loadData()
    } catch (err) {
      setError(err.message)
    }
  }

  const filtered = (items, fields) => {
    const q = search.toLowerCase()
    if (!q) return items
    return items.filter(item =>
      fields.some(field => String(item[field] ?? '').toLowerCase().includes(q))
    )
  }

  if (loading && !user) {
    return <div className="loading-screen">✚ InaCare is loading...</div>
  }

  if (!user) return <Login onLogin={setUser} />

  const stats = [
    { label: 'Registered Mothers', value: data.mothers.length, icon: '♡', color: 'green' },
    { label: 'Appointments', value: data.appointments.length, icon: '▣', color: 'cream' },
    { label: 'Midwives', value: data.midwives.length, icon: '✚', color: 'mint' },
    { label: 'Prenatal Visits', value: data.visits.length, icon: '♥', color: 'peach' },
  ]

  const upcoming = data.appointments.filter(a =>
    a.appointment_date >= today &&
    !['cancelled', 'completed'].includes(a.status)
  )

  const missed = data.appointments.filter(a => a.status === 'missed')

  function heading() {
    return (
      <div className="page-heading">
        <div>
          <span className="eyebrow">INACARE / {page.toUpperCase()}</span>
          <h1>{titles[page]}</h1>
          <p>Manage your prenatal healthcare information.</p>
        </div>
        {canAdd[page] && (
          <button className="primary-btn" onClick={() => openForm(page)}>
            + Add New
          </button>
        )}
      </div>
    )
  }

  function table(headers, rows) {
    return (
      <div className="table-wrap">
        <table>
          <thead>
            <tr>{headers.map(h => <th key={h}>{h}</th>)}</tr>
          </thead>
          <tbody>{rows}</tbody>
        </table>
      </div>
    )
  }

  function renderPage() {
    if (page === 'dashboard') {
      return (
        <>
          <div className="welcome-banner">
            <div>
              <span>WELCOME TO INACARE</span>
              <h2>Hello, {user.full_name?.split(' ')[0]}! ♡</h2>
              <p>Here's what's happening with your prenatal healthcare services.</p>
            </div>
            <div className="banner-icon">✚</div>
          </div>

          <div className="stats-grid">
            {stats.map(s => (
              <div className="stat-card" key={s.label}>
                <div className={`stat-icon ${s.color}`}>{s.icon}</div>
                <div>
                  <p>{s.label}</p>
                  <h2>{s.value}</h2>
                </div>
              </div>
            ))}
          </div>

          <div className="dashboard-grid">
            <section className="panel">
              <div className="panel-heading">
                <div>
                  <h3>Upcoming Appointments</h3>
                  <p>Your next scheduled prenatal checkups</p>
                </div>
                <button className="text-btn" onClick={() => setPage('appointments')}>View all →</button>
              </div>
              {upcoming.length ? upcoming.slice(0, 5).map(a => (
                <div className="appointment-item" key={a.appointment_id}>
                  <div className="calendar-icon">♡</div>
                  <div className="appointment-info">
                    <strong>{a.mother_name}</strong>
                    <span>{dateLabel(a.appointment_date)} · {timeLabel(a.appointment_time)}</span>
                    <small>{a.midwife_name}</small>
                  </div>
                  <Status value={a.status} />
                </div>
              )) : <p className="empty">No upcoming appointments.</p>}
            </section>

            <section className="panel">
              <div className="panel-heading">
                <div>
                  <h3>Quick Overview</h3>
                  <p>InaCare activity summary</p>
                </div>
              </div>
              <div className="overview-row">
                <span>Available schedules</span>
                <strong>{data.schedules.filter(s => s.status === 'available').length}</strong>
              </div>
              <div className="overview-row">
                <span>Missed appointments</span>
                <strong>{missed.length}</strong>
              </div>
              <div className="overview-row">
                <span>Barangays covered</span>
                <strong>{data.barangays.length}</strong>
              </div>
              <div className="overview-note">
                <span>♡</span>
                <p>Better care starts with organized prenatal checkups.</p>
              </div>
            </section>
          </div>
        </>
      )
    }

    if (page === 'appointments') {
      const rows = filtered(data.appointments, ['mother_name', 'midwife_name', 'status'])
      return (
        <section className="panel">
          <div className="panel-heading">
            <div>
              <h3>All Appointments</h3>
              <p>Track and manage prenatal appointment requests.</p>
            </div>
            <span className="count">{rows.length} records</span>
          </div>
          {table(
            ['Mother', 'Midwife', 'Date', 'Time', 'Status', 'Actions'],
            rows.map(a => (
              <tr key={a.appointment_id}>
                <td><strong>{a.mother_name}</strong></td>
                <td>{a.midwife_name}</td>
                <td>{dateLabel(a.appointment_date)}</td>
                <td>{timeLabel(a.appointment_time)}</td>
                <td><Status value={a.status} /></td>
                <td className="actions">
                  {isMidwife && a.status === 'pending' &&
                    <button className="small-btn" onClick={() => updateAppointment(a.appointment_id, 'confirmed')}>Confirm</button>}
                  {isMidwife && ['pending', 'confirmed'].includes(a.status) &&
                    <button className="small-btn" onClick={() => updateAppointment(a.appointment_id, 'completed')}>Complete</button>}
                  {isMother && ['pending', 'confirmed'].includes(a.status) &&
                    <button className="small-btn danger-btn" onClick={() => updateAppointment(a.appointment_id, 'cancelled')}>Cancel</button>}
                </td>
              </tr>
            ))
          )}
          {!rows.length && <p className="empty">No appointments found.</p>}
        </section>
      )
    }

    if (page === 'mothers') {
      const rows = filtered(data.mothers, ['full_name', 'address', 'contact_number'])
      return (
        <section className="panel">
          <div className="panel-heading">
            <div>
              <h3>Registered Mothers</h3>
              <p>Pregnant mothers registered in the system.</p>
            </div>
            <span className="count">{rows.length} records</span>
          </div>
          {table(
            ['Mother Name', 'Age', 'Address', 'Contact', 'Expected Delivery', 'Barangay', 'Action'],
            rows.map(m => (
              <tr key={m.mother_id}>
                <td><strong>{m.full_name}</strong></td>
                <td>{m.age}</td>
                <td>{m.address}</td>
                <td>{m.contact_number}</td>
                <td>{dateLabel(m.expected_delivery_date)}</td>
                <td>{data.barangays.find(b => b.barangay_id == m.barangay_id)?.barangay_name || m.barangay_id}</td>
                <td>
                  {(isAdmin || isBhw || isMother || isMidwife) &&
                    <button className="small-btn" onClick={() => openForm('mothers', m)}>View / Edit</button>}
                </td>
              </tr>
            ))
          )}
          {!rows.length && <p className="empty">No mother records found.</p>}
        </section>
      )
    }

    if (page === 'midwives') {
      const rows = filtered(data.midwives, ['full_name', 'barangay_name'])
      return (
        <section className="panel">
          <div className="panel-heading">
            <div>
              <h3>Midwife Directory</h3>
              <p>Midwives assigned to your barangays.</p>
            </div>
            <span className="count">{rows.length} midwives</span>
          </div>
          <div className="midwife-grid">
            {rows.map(m => (
              <div className="midwife-card" key={m.midwife_id}>
                <div className="midwife-avatar">✚</div>
                <h3>{m.full_name}</h3>
                <p>Licensed Midwife</p>
                <div className="midwife-location">⌂ {m.barangay_name}</div>
                <button className="outline-btn" onClick={() => setPage('schedules')}>View Schedules</button>
              </div>
            ))}
          </div>
          {!rows.length && <p className="empty">No midwives found.</p>}
        </section>
      )
    }

    if (page === 'schedules') {
      const rows = filtered(data.schedules, ['midwife_name', 'barangay_name', 'status'])
      return (
        <section className="panel">
          <div className="panel-heading">
            <div>
              <h3>Schedule Management</h3>
              <p>Manage available and unavailable midwife schedules.</p>
            </div>
            <span className="count">{rows.length} schedules</span>
          </div>
          {table(
            ['Midwife', 'Barangay', 'Date', 'Start Time', 'End Time', 'Status', 'Actions'],
            rows.map(s => (
              <tr key={s.schedule_id}>
                <td><strong>{s.midwife_name}</strong></td>
                <td>{s.barangay_name}</td>
                <td>{dateLabel(s.schedule_date)}</td>
                <td>{timeLabel(s.start_time)}</td>
                <td>{timeLabel(s.end_time)}</td>
                <td><Status value={s.status} /></td>
                <td className="actions">
                  {(isAdmin || (isMidwife && data.midwives.some(m => m.midwife_id == s.midwife_id && m.user_id == user.user_id))) &&
                    <>
                      <button className="small-btn" onClick={() => openForm('schedules', s)}>Edit</button>
                      {isAdmin && <button className="small-btn danger-btn" onClick={() => deleteSchedule(s.schedule_id)}>Delete</button>}
                    </>}
                </td>
              </tr>
            ))
          )}
          {!rows.length && <p className="empty">No schedules found.</p>}
        </section>
      )
    }

    if (page === 'visits') {
      const rows = filtered(data.visits, ['mother_name', 'remarks', 'status'])
      return (
        <section className="panel">
          <div className="panel-heading">
            <div>
              <h3>Prenatal Visit Records</h3>
              <p>Monitor completed and missed prenatal checkups.</p>
            </div>
            <span className="count">{rows.length} visits</span>
          </div>
          {table(
            ['Mother', 'Visit Date', 'Weight (kg)', 'Blood Pressure', 'Remarks', 'Status'],
            rows.map(v => (
              <tr key={v.visit_id}>
                <td><strong>{v.mother_name}</strong></td>
                <td>{dateLabel(v.visit_date)}</td>
                <td>{v.weight || '—'}</td>
                <td>{v.blood_pressure || '—'}</td>
                <td>{v.remarks || '—'}</td>
                <td><Status value={v.status} /></td>
              </tr>
            ))
          )}
          {!rows.length && <p className="empty">No prenatal visits recorded.</p>}
        </section>
      )
    }

    if (page === 'barangays') {
      const rows = filtered(data.barangays, ['barangay_name'])
      return (
        <section className="panel">
          <div className="panel-heading">
            <div>
              <h3>Barangay Directory</h3>
              <p>Barangays registered in InaCare.</p>
            </div>
            <span className="count">{rows.length} barangays</span>
          </div>
          {table(
            ['Barangay ID', 'Barangay Name', 'Registered Mothers', 'Action'],
            rows.map(b => (
              <tr key={b.barangay_id}>
                <td>#{b.barangay_id}</td>
                <td><strong>{b.barangay_name}</strong></td>
                <td>{data.mothers.filter(m => m.barangay_id == b.barangay_id).length}</td>
                <td>{isAdmin &&
                  <button className="small-btn" onClick={() => openForm('barangays', b)}>Edit</button>}
                </td>
              </tr>
            ))
          )}
          {!rows.length && <p className="empty">No barangays found.</p>}
        </section>
      )
    }
  }

  function renderFormFields() {
    const fields = {
      appointments: [
        ['midwife_id', 'Select Midwife', 'select', data.midwives.map(m => [m.midwife_id, m.full_name])],
        ['appointment_date', 'Appointment Date', 'date'],
        ['appointment_time', 'Appointment Time', 'time'],
      ],
      mothers: [
        ['full_name', 'Full Name', 'text'],
        ['age', 'Age', 'number'],
        ['address', 'Complete Address', 'text'],
        ['contact_number', 'Contact Number', 'tel'],
        ['barangay_id', 'Barangay', 'select', data.barangays.map(b => [b.barangay_id, b.barangay_name])],
        ['expected_delivery_date', 'Expected Delivery Date', 'date'],
      ],
      schedules: [
        ['midwife_id', 'Select Midwife', 'select', data.midwives.map(m => [m.midwife_id, m.full_name])],
        ['schedule_date', 'Schedule Date', 'date'],
        ['start_time', 'Start Time', 'time'],
        ['end_time', 'End Time', 'time'],
        ['status', 'Schedule Status', 'select', [['available', 'Available'], ['unavailable', 'Unavailable']]],
      ],
      visits: [
        ['mother_id', 'Select Mother', 'select', data.mothers.map(m => [m.mother_id, m.full_name])],
        ['appointment_id', 'Appointment ID (Optional)', 'select', [['', 'No linked appointment'], ...data.appointments.filter(a => a.status !== 'completed' && a.status !== 'cancelled').map(a => [a.appointment_id, `#${a.appointment_id} - ${a.mother_name}`])]],
        ['visit_date', 'Visit Date', 'date'],
        ['weight', 'Weight (kg)', 'number'],
        ['blood_pressure', 'Blood Pressure', 'text'],
        ['remarks', 'Remarks', 'textarea'],
        ['status', 'Visit Status', 'select', isBhw ? [['completed', 'Completed']] : [['completed', 'Completed'], ['missed', 'Missed']]],
      ],
      barangays: [
        ['barangay_name', 'Barangay Name', 'text'],
      ],
    }

    return (fields[page] || []).map(([key, label, type, options]) => (
      <div className="form-field" key={key}>
        <label>{label}</label>
        {type === 'select' ? (
          <select
            value={form[key] ?? ''}
            onChange={e => changeField(key, e.target.value)}
            required={key !== 'appointment_id'}
          >
            <option value="">Choose {label}</option>
            {(options || []).map(([value, name]) => (
              <option key={value} value={value}>{name}</option>
            ))}
          </select>
        ) : type === 'textarea' ? (
          <textarea
            value={form[key] ?? ''}
            onChange={e => changeField(key, e.target.value)}
            rows="3"
          />
        ) : (
          <input
            type={type}
            min={type === 'date' ? today : type === 'number' ? '0' : undefined}            
            step={key === 'weight' ? '0.01' : undefined}
            value={form[key] ?? ''}
            onChange={e => changeField(key, e.target.value)}
            required={!['weight', 'blood_pressure', 'remarks'].includes(key)}
          />
        )}
      </div>
    ))
  }

  return (
    <div className="app-shell">
      {menuOpen && <div className="menu-backdrop" onClick={() => setMenuOpen(false)} />}
<aside className={`sidebar ${menuOpen ? 'open' : ''}`}>
        <div className="sidebar-brand">
          <div className="brand-mark small">✚</div>
          <div>
            <h2>Ina<span>Care</span></h2>
            <small>Prenatal Care System</small>
          </div>
        </div>

        <div className="nav-label">MAIN MENU</div>
        <nav>
          {menu.filter(item => item.id !== 'barangays' || isAdmin).map(item => (
            <button
              key={item.id}
              className={`nav-item ${page === item.id ? 'active' : ''}`}
              onClick={() => {
                setPage(item.id)
                setSearch('')
                setError('')
                setNotice('')
                setMenuOpen(false)
              }}
            >
              <span className="nav-icon"><Icon name={item.icon} size={19} /></span>
              {item.label}
              {page === item.id && <span className="nav-indicator" />}
            </button>
          ))}
        </nav>

        <div className="sidebar-bottom">
          <div className="support-card">
            <span><Icon name="heart" size={24} /></span>
            <strong>Care with confidence.</strong>
            <p>Supporting healthier mothers and happier families.</p>
          </div>
          <button className="logout-btn" onClick={logout}><Icon name="logout" size={18} /> Sign Out</button>
          <small className="sidebar-version">INACARE · VERSION 1.0</small>
        </div>
      </aside>

      <main className="main-area">
        <header className="topbar">
         <button className="menu-toggle" onClick={() => setMenuOpen(v => !v)} aria-label="Toggle menu"> 
  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    strokeWidth="2" strokeLinecap="round">
    <line x1="3" y1="6" x2="21" y2="6" />
    <line x1="3" y1="12" x2="21" y2="12" />
    <line x1="3" y1="18" x2="21" y2="18" />
  </svg>
</button>
          <div className="mobile-brand">✚ Ina<span>Care</span></div>
          <div className="topbar-right">
            <div className="user-avatar">{user.full_name?.charAt(0)?.toUpperCase()}</div>
            <div className="user-details">
              <strong>{user.full_name}</strong>
              <span>{role?.replace('_', ' ')}</span>
            </div>
          </div>
        </header>

        <div className="content">
          {heading()}

          <div className="toolbar">
            <span>Overview / {titles[page]}</span>
            {page !== 'dashboard' && (
              <input
                className="search-input"
                placeholder="⌕  Search records..."
                value={search}
                onChange={e => setSearch(e.target.value)}
              />
            )}
          </div>

          {error && <div className="alert error">⚠ {error}</div>}
          {notice && <div className="alert success">✓ {notice}</div>}

          {loading ? <div className="empty">Loading records...</div> : renderPage()}

          <footer className="footer">
            <span>© 2026 InaCare Prenatal Checkup Scheduler</span>
            <span>Made with ♡ for better maternal care</span>
          </footer>
        </div>
      </main>

      {showForm && (
        <div className="modal-backdrop" onClick={closeForm}>
          <section className="modal" onClick={e => e.stopPropagation()}>
            <div className="modal-heading">
              <div>
                <span className="eyebrow">INACARE / FORM</span>
                <h2>{editing ? 'Update' : 'Add'} {page === 'schedules' ? 'Schedule' : page === 'visits' ? 'Prenatal Visit' : page === 'appointments' ? 'Appointment' : page === 'mothers' ? 'Mother Record' : 'Barangay'}</h2>
              </div>
              <button className="close-btn" onClick={closeForm}>×</button>
            </div>

            <form onSubmit={saveForm}>
              <div className="form-grid">{renderFormFields()}</div>
              {error && <div className="alert error">{error}</div>}
              <div className="modal-actions">
                <button type="button" className="outline-btn" onClick={closeForm}>Cancel</button>
                <button className="primary-btn" disabled={saving}>
                  {saving ? 'Saving...' : 'Save Information'}
                </button>
              </div>
            </form>
          </section>
        </div>
      )}
    </div>
  )
}

export default App