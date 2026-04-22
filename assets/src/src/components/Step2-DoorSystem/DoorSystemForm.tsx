import React from 'react'
import './DoorSystemForm.scss'
import { constants } from '../../../constants'

interface FormData {
  // openningDirection: "Left Swing" | "Right Swing"
  // doorType: "Single Door" | "Double Door"
  // transformType: "None" | "Rectangle"
  // sidelightType: "None" | "Left" | "Right" | "Both"
  openningDirection: string
  doorType: string
  transformType: string
  sidelightType: string
}

interface DoorSystemFormProps {
  formData: FormData
  onFormChange: (field: string, value: string) => void
  onNext: () => void
  onPrev: () => void
}

const base_url = constants.base_url

const openningDirection = {
  sectionTitle: "Openning Direction",
  stateKey: "openningDirection",
  items: [
    { value: "Left Swing", image: `${base_url}/images/door-system/left-swing.png` },
    { value: "Right Swing", image: `${base_url}/images/door-system/right-swing.png` },
  ]
}

const doorType = {
  sectionTitle: "Door Type",
  stateKey: "doorType",
  items: [
    { value: "Single Door", image: `${base_url}/images/door-system/single-door.png` },
    { value: "Double Door", image: `${base_url}/images/door-system/double-door.png` },
  ]
}

const transformType = {
  sectionTitle: "Transform Type",
  stateKey: "transformType",
  items: [
    { value: "None", image: `${base_url}/images/door-system/none.png` },
    { value: "Rectangle", image: `${base_url}/images/door-system/rectangle.png` },
  ]
}

const sidelightType = {
  sectionTitle: "Sidelight Type",
  stateKey: "sidelightType",
  items: [
    { value: "None", image: `${base_url}/images/door-system/none.png` },
    { value: "Left", image: `${base_url}/images/door-system/left.png` },
    { value: "Right", image: `${base_url}/images/door-system/right.png` },
    { value: "Both", image: `${base_url}/images/door-system/both.png` },
  ]
}

const renderData = [
  openningDirection,
  doorType,
  transformType,
  sidelightType,
]

const DoorSystemForm: React.FC<DoorSystemFormProps> = ({ formData, onFormChange, onNext, onPrev }) => {

  return (
    <div className="DoorSystemForm">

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

export default DoorSystemForm
