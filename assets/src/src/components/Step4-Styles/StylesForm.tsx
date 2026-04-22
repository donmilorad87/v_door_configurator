import React from 'react'
import './StylesForm.scss'
import { constants } from '../../../constants'

interface FormData {
  frameStyle: string
  doorStyle: string
}

interface DoorSystemFormProps {
  formData: FormData
  onFormChange: (field: string, value: string) => void
  onNext: () => void
  onPrev: () => void
}

const base_url = constants.base_url

const frameStyle = {
  sectionTitle: "Frame Style",
  stateKey: "frameStyle",
  items: [
    { value: "Mahogany", image: `${base_url}/images/door-styles/mahogany.png` },
    { value: "Smooth", image: `${base_url}/images/door-styles/smooth.png` },
  ]
}

const doorStyle = {
  sectionTitle: "Door Style",
  stateKey: "doorStyle",
  items: [
    { value: "Mahogany", image: `${base_url}/images/door-styles/mahogany.png` },
    { value: "Oak", image: `${base_url}/images/door-styles/oak.png` },
    { value: "Maple", image: `${base_url}/images/door-styles/maple.png` },
    { value: "Smooth", image: `${base_url}/images/door-styles/smooth.png` },
  ]
}

const renderData = [
  frameStyle,
  doorStyle
]

const StylesForm: React.FC<DoorSystemFormProps> = ({ formData, onFormChange, onNext, onPrev }) => {

  return (
    <div className="StylesForm">

      {
        renderData.map((section, index) => (
          <div className="form-section" key={index}>
            <div className='section-header'>
              <label className="form-label">{section.sectionTitle}</label> <div className='form-divider'></div>
            </div>
            <div className="image-options">
              {section.items.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${item.value === formData[section.stateKey as keyof FormData] ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange(section.stateKey as keyof FormData, item.value)
                    onFormChange(`${section.stateKey}Image`, item.image)
                  }}
                >
                  <div className='image-wrapper'>
                    <img src={item.image} alt={item.value} />
                  </div>
                  <span className='image-label'>{item.value}</span>
                </div>
              ))}
            </div>
          </div>
        ))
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

export default StylesForm
