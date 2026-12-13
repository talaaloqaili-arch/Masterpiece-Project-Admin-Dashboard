import { Head, usePage } from '@inertiajs/react'
import { useState } from 'react'
import PublicLayout from '../Layouts/PublicLayout'
import useScrollReveal from '../hooks/useScrollReveal'

const steps = [
  {
    icon: 'fa-plus',
    title: 'Share the skills you know',
    description: 'Tell the community what you can teach and what you would love to learn. Small skills count, too.',
    example: 'I can teach Python. I want to learn Figma.',
  },
  {
    icon: 'fa-user-group',
    title: 'Find a complementary peer',
    description: 'Explore listings and connect with a student whose strengths match your learning goals.',
    example: 'They know Figma. They want to learn Python.',
  },
  {
    icon: 'fa-arrows-rotate',
    title: 'Exchange knowledge together',
    description: 'Send a request, schedule sessions, chat, and take turns teaching. Review each other when you finish.',
    example: 'Two students. Two skills. Shared progress.',
  },
]

const faqs = [
  {
    question: 'Do I need to be an expert to teach?',
    answer: 'Not at all. Share something you understand well enough to help a peer get started. Be clear about your proficiency level and learn together along the way.',
  },
  {
    question: 'What kinds of skills can I exchange?',
    answer: 'Programming, UI/UX design, digital marketing, data analysis, languages, video editing and more. An administrator curates the skill catalog so listings stay organised.',
  },
  {
    question: 'How does an exchange work?',
    answer: 'Find a listing, send a request with a short message and the skill you offer in return. When the owner accepts, the exchange becomes active and you can schedule sessions and message each other.',
  },
  {
    question: 'Can we learn online or meet in person?',
    answer: 'Plan a format that works for both of you. Add a meeting link to online sessions. For in-person sessions, choose a public place and keep your boundaries clear.',
  },
  {
    question: 'What happens after we finish?',
    answer: 'Either partner marks the exchange as completed. You can then review each other with a 1–5 star rating and a comment.',
  },
  {
    question: 'How do I report a problem?',
    answer: 'Use the “Report” button on a profile, listing or message. Our administrators review every report.',
  },
]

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

export default function HowItWorks() {
  const { props } = usePage()
  const siteName = props.platform?.site_name || 'SkillBridge'
  const [activeFaq, setActiveFaq] = useState(0)
  useScrollReveal()

  return (
    <>
      <Head title={`How It Works · ${siteName}`} />
      <section className="wrap">
        <span className="tag" data-reveal="up">How It Works</span>
        <h2 data-reveal="up" data-reveal-delay="70">Three simple steps. A two-way win.</h2>
        <p className="mu" data-reveal="up" data-reveal-delay="140">No one-way lectures. Just students helping students move forward.</p>
        <div className="g3">
          {steps.map((step, index) => (
            <div className="step" data-reveal="up" data-reveal-delay={index ? index * 90 : undefined} key={step.title}>
              <b className="n">0{index + 1}</b>
              <div className="ic"><i className={`fa-solid ${step.icon}`} /></div>
              <h3>{step.title}</h3>
              <p className="mu">{step.description}</p>
              <div className="ex">{step.example}</div>
            </div>
          ))}
        </div>
        <div className="row" style={{ marginTop: 40 }}>
          <a className="b by lg" href={props.urls?.exploreSkills} data-reveal="up">
            Start exploring <i className="fa-solid fa-arrow-right" />
          </a>
        </div>
      </section>

      <section className="alt" id="faq">
        <div className="wrap faq">
          <div>
            <span className="tag" data-reveal="up">A Few Things To Know</span>
            <h2 data-reveal="up" data-reveal-delay="70">Curious? You’re in good company.</h2>
            <p className="mu" data-reveal="up" data-reveal-delay="140">A little clarity before your first exchange.</p>
          </div>
          <div id="faqList">
            {faqs.map((faq, index) => {
              const isOpen = activeFaq === index

              return (
                <div
                  className={`fi${isOpen ? ' on' : ''}`}
                  data-reveal="up"
                  data-reveal-delay={Math.min(index * 55, 275)}
                  key={faq.question}
                >
                  <button
                    className="fq"
                    type="button"
                    aria-expanded={isOpen}
                    onClick={() => setActiveFaq(isOpen ? null : index)}
                  >
                    {faq.question} <span className="fx"><i className="fa-solid fa-chevron-down" /></span>
                  </button>
                  <div className="fa">{faq.answer}</div>
                </div>
              )
            })}
          </div>
        </div>
      </section>

      <JoinCallout />
    </>
  )
}

HowItWorks.layout = (page) => <PublicLayout>{page}</PublicLayout>
