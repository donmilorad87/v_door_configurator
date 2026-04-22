import React from 'react'
import './Stepper.scss'

interface Step {
  id: number
  label: string
}

interface StepperProps {
  steps: Step[]
  currentStep: number
  setStep: React.Dispatch<React.SetStateAction<number>>
}

const Stepper: React.FC<StepperProps> = ({ steps, currentStep, setStep }) => {

  const handleStepClick = (stepId: number) => {
    if (stepId < currentStep) {
      setStep(stepId)
    }
  }

  return (
    <div className="Stepper">
      {steps.map((step, index) => (
        <React.Fragment key={step.id}>
          <div className={`step ${step.id < currentStep ? 'completed' : step.id === currentStep ? 'active' : 'pending'}`}>
            <div
              className={`step-circle ${step.id < currentStep ? 'completed' : step.id === currentStep ? 'active' : 'pending'}`}
              onClick={() => handleStepClick(step.id)}
            >
              {step.id < currentStep ? '✓' : step.id}
            </div>
            <div className={`step-label ${step.id < currentStep ? 'completed' : step.id === currentStep ? 'active' : 'pending'}`}>
              {step.label}
            </div>
          </div>
          {index < steps.length - 1 && (
            <div className={`step-line ${step.id < currentStep ? 'completed' : step.id === currentStep ? 'active' : 'pending'}`} />
          )}
        </React.Fragment>
      ))}
    </div>
  )
}

export default Stepper
