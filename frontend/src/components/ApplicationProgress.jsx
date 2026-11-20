import { APPLICATION_STEPS, isOffTrack, stepIndex } from '../lib/applicationStatus'

function ApplicationProgress({ compact = false, status }) {
  const current = stepIndex(status)
  const offTrack = isOffTrack(status)

  return (
    <ol className={`application-progress ${compact ? 'application-progress-compact' : ''}`.trim()}>
      {APPLICATION_STEPS.map((step, index) => {
        const state = offTrack
          ? index === 0
            ? 'complete'
            : 'muted'
          : index < current
            ? 'complete'
            : index === current
              ? 'current'
              : 'upcoming'

        return (
          <li className={`application-progress-step is-${state}`} key={step.value}>
            <span className="application-progress-marker" aria-hidden="true" />
            <span className="application-progress-label">{step.label}</span>
          </li>
        )
      })}
    </ol>
  )
}

export default ApplicationProgress
