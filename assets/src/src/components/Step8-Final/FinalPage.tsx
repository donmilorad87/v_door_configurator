import React from 'react'
import './FinalPage.scss'

interface FinalPageProps {
  onPrev: () => void
  onRestart: () => void
}

const FinalPage: React.FC<FinalPageProps> = ({ onPrev, onRestart }) => {
  return (
    <div className="final-page">
      <div className="final-content">


        <div className="final-header">
          <svg width="64" height="64" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M9 12L11 14L15 10M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        <h2 className="final-title">Configuration Submitted!</h2>
        </div>
        
        
        <p className="final-message">
          Thank you for using our door configurator.
          <br/>
          Your custom door configuration has been submitted successfully.
        </p>
        
        <div className="final-details">
          <h3>What happens next?</h3>
          <ul>
            <li>Our team will review your configuration</li>
            <li>You'll receive a detailed quote within 24-48 hours</li>
            <li>We'll contact you to discuss installation options</li>
            <li>Your custom door will be manufactured to your specifications</li>
          </ul>
        </div>
        
        <div className="final-actions">
          <button
            onClick={() => {
              // Return to the page WITHOUT the configurator hash so a fresh
              // visit doesn't auto-reopen the configurator on load.
              const clean = window.location.pathname + window.location.search;
              window.location.replace(clean);
            }}
            className="btn btn-secondary"
          >
            Exit Configurator
          </button>
          <button onClick={onRestart} className="btn btn-primary">
            Start New Configuration
          </button>
        </div>
      </div>
    </div>
  )
}

export default FinalPage
