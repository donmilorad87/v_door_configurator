import React, { useEffect } from 'react'
import './HardwareForm.scss'
import { constants } from '../../../constants'
import { mulipointSystems } from './hardware'
import { translateValue } from '../../data/translateValue'

interface FormData {
  lockingType: string // Tabular or Mulipoint
  lockingSystem: string
}

interface DoorSystemFormProps {
  formData: FormData
  onFormChange: (field: string, value: string) => void
  onNext: () => void
  onPrev: () => void
}

const tubularSystems = [
  { value: "Single Bore Passage Only" },
  { value: "Double Bore Deadbolt & Passage" },
  { value: "Roller Latch" }
]

const ColorForm: React.FC<DoorSystemFormProps> = ({ formData, onFormChange, onNext, onPrev }) => {

  useEffect(() => {
    onFormChange('lockingSystem', '');
    onFormChange('lockingSystemImage', '');
  }, [formData.lockingType])

  return (
    <div className="HardwareForm">

      <div className="form-section">

        <div className='section-header'>
          <label className="form-label">Locking System </label> <div className='form-divider'></div>
        </div>

        <div className="form-tabs">

          <div
            className={`form-tab ${formData.lockingType === 'Tubular' ? 'selected' : ''}`}
            onClick={() => onFormChange('lockingType', "Tubular")}>
            {translateValue('Tubular')}
          </div>

          <div
            className={`form-tab ${formData.lockingType === 'Mulipoint' ? 'selected' : ''}`}
            onClick={() => onFormChange('lockingType', "Mulipoint")}>
            {translateValue('Mulipoint')}
          </div>

        </div>

        {formData.lockingType === 'Tubular' ?
          <div className="button-options">
            {tubularSystems.map((item, index) => (
              <button
                key={index}
                className={`button-option ${item.value === formData.lockingSystem ? 'selected' : ''}`}
                onClick={() => {
                  onFormChange('lockingSystem', item.value)
                  onFormChange('lockingSystemImage', '')
                }}

              >
                {translateValue(item.value)}
              </button>
            ))}
          </div>
          : null
        }

      </div>

      {formData.lockingType === 'Mulipoint' ?
        <div className="form-section">
          <div className="image-options">
            {mulipointSystems.map((item, index) => (
              <div
                key={index}
                className={`image-option ${item.value === formData.lockingSystem ? 'selected' : ''}`}
                onClick={() => {
                  onFormChange("lockingSystem", item.value)
                  onFormChange("lockingSystemImage", item.image)
                }}
              >
                <div className='image-wrapper'>
                  <img src={item.image} alt={translateValue(item.value)} />
                </div>
                <span className='image-label'>{translateValue(item.value)}</span>
              </div>
            ))}
          </div>
        </div>
        : null
      }

      <div className="form-actions">
        <button onClick={onPrev} className="btn btn-secondary">
          Prev
        </button>
        <button onClick={onNext} className="btn btn-primary">
          Next
        </button>
      </div>
    </div>
  )
}

export default ColorForm

