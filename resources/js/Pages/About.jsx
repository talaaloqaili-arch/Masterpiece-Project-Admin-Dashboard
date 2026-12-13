import { Head, usePage } from '@inertiajs/react'
import PublicLayout from '../Layouts/PublicLayout'
import useScrollReveal from '../hooks/useScrollReveal'

function JoinCallout() {
  const { auth = {}, platform = {}, urls = {} } = usePage().props
  const destination = auth.user ? urls.listingsBrowse : urls.register

  return (
    <div className="join" data-reveal="up">
      <div style={{ fontSize: 28 }}><i className="fa-solid fa-wand-magic-sparkles" style={{ color: 'var(--y)' }} /></div>
      <h2 style={{ marginTop: 10 }}>Your next chapter starts with a skill.</h2>
      <p className="mu">Bring what you know. Discover what you can become. Find your people at {platform.site_name}.</p>
      <a className="b by lg" href={destination}>
        {auth.user ? 'Browse skills' : `Join ${platform.site_name}`} <i className="fa-solid fa-arrow-right" />
      </a>
      <div className="mu" style={{ fontSize: 12, marginTop: 14 }}>Teach a little. Learn a lot. Grow together.</div>
    </div>
  )
}

export default function About() {
  const { props } = usePage()
  const siteName = props.platform?.site_name || 'SkillBridge'
  useScrollReveal()

  return (
    <>
      <Head title={`About Us · ${siteName}`} />
      <section className="dark">
        <div className="wrap about">
          <div data-reveal="left">
            <span className="tag">About Us</span>
            <h2>Good things grow when we share.</h2>
            <p className="mu">SkillBridge is built around a simple belief: every student has something to teach and something to learn. We bring those strengths together through practical, mutual skill exchange.</p>
            <p className="mu" style={{ marginTop: 12 }}>Like a bridge, we connect people through collaboration. Our goal is to make learning feel more human, more accessible, and more connected to the future you are building.</p>
            <div className="chk">
              <span><i className="fa-solid fa-check" /> Be curious</span>
              <span><i className="fa-solid fa-check" /> Be generous</span>
              <span><i className="fa-solid fa-check" /> Grow together</span>
            </div>
          </div>
          <div className="imgc" data-reveal="right" data-reveal-delay="120">
            <svg viewBox="0 0 480 300" role="img" aria-label="Two students sharing skills across a bridge">
              <circle cx="240" cy="145" r="125" fill="var(--y)" opacity=".18" />
              <path d="M35 225Q240 55 445 225" fill="none" stroke="var(--y)" strokeWidth="8" strokeLinecap="round" />
              <rect x="20" y="220" width="440" height="14" rx="7" fill="#f8fafc" />
              <path d="M100 152V220M170 152V220M240 130V220M310 152V220M380 152V220" stroke="#f8fafc" strokeWidth="3" opacity=".45" />
              <path d="M0 270q30-12 60 0t60 0 60 0 60 0 60 0 60 0 60 0 60 0 60 0v30H0z" fill="var(--y)" opacity=".35" />
              <path d="M85 220v-38a35 35 0 0 1 70 0v38z" fill="#f8fafc" />
              <circle cx="120" cy="145" r="25" fill="#f2c29b" />
              <path d="M95 144a25 25 0 0 1 50 0c-12-8-34-8-50 0z" fill="#2b2118" />
              <path d="M325 220v-38a35 35 0 0 1 70 0v38z" fill="var(--y)" />
              <circle cx="360" cy="145" r="25" fill="#d9a37a" />
              <path d="M335 144a25 25 0 0 1 50 0c-12-8-34-8-50 0z" fill="#5a3a22" />
              <rect x="44" y="48" width="100" height="36" rx="18" fill="#fffdf6" />
              <text x="94" y="71" textAnchor="middle" fontSize="15" fontWeight="700" fill="#1e293b">Python</text>
              <rect x="337" y="48" width="100" height="36" rx="18" fill="#fffdf6" />
              <text x="387" y="71" textAnchor="middle" fontSize="15" fontWeight="700" fill="#1e293b">Figma</text>
            </svg>
            <h3>A community, not a classroom.</h3>
            <p className="mu">Bring your curiosity. Leave with more possibilities.</p>
          </div>
        </div>
      </section>

      <section className="wrap">
        <span className="tag" data-reveal="up">What you can do here</span>
        <h2 data-reveal="up" data-reveal-delay="70">Everything you need for a fair exchange.</h2>
        <div className="g3">
          <div className="step" data-reveal="up">
            <div className="ic"><i className="fa-solid fa-id-card" /></div>
            <h3>Build your skill profile</h3>
            <p className="mu">List what you can teach, what you want to learn, and when you are available.</p>
          </div>
          <div className="step" data-reveal="up" data-reveal-delay="90">
            <div className="ic"><i className="fa-solid fa-handshake" /></div>
            <h3>Request and manage exchanges</h3>
            <p className="mu">Send requests, accept partners, schedule sessions with meeting links, and chat privately.</p>
          </div>
          <div className="step" data-reveal="up" data-reveal-delay="180">
            <div className="ic"><i className="fa-solid fa-star" /></div>
            <h3>Earn trust with reviews</h3>
            <p className="mu">After each completed exchange, both partners rate each other to keep the community helpful and safe.</p>
          </div>
        </div>
      </section>

      <JoinCallout />
    </>
  )
}

About.layout = (page) => <PublicLayout>{page}</PublicLayout>
