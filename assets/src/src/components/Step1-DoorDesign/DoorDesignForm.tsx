import React, { useEffect } from 'react'
import './DoorDesignForm.scss'
import { constants } from '../../../constants'

interface FormData {
  doorDesign: string
  doorDesignImage: string
}

interface DoorDesignFormProps {
  formData: FormData
  onFormChange: (field: string, value: string) => void
  onNext: () => void
  onPrev: () => void
}

const doorDesigns = [
  { value: 'Ace', image: `${constants.base_url}/images/door-designs/ace.png` },
  { value: 'Barn', image: `${constants.base_url}/images/door-designs/barn.png` },
]

const blankImage = `${constants.base_url}/images/multipoint/blank-image.png`

const DoorDesignForm: React.FC<DoorDesignFormProps> = ({ formData, onFormChange, onNext, onPrev }) => {

  // useEffect(() => {
  //   const reactCofiguratorData =  document.getElementById("react-configurator-data")
  //   if (reactCofiguratorData) {
  //     const productTitle = reactCofiguratorData.dataset.title
  //     const productImage = reactCofiguratorData.dataset.picture
  //     onFormChange("doorDesign", productTitle!.trim())
  //     onFormChange("doorDesignImage", productImage!.trim())
  //   }
  // }, [])

  return (
    <div className="DoorDesignForm">

      <div className="form-section">

        <div className='section-header'>
          <label className="form-label">Door Design</label> <div className='form-divider'></div>
        </div>

        <div className="image-options">

          {/* <div className="image-option disabled">
            <div className='image-wrapper'>
              <img src={formData.doorDesignImage || blankImage} alt="door design" />
            </div>
            <span className='image-label'>{formData.doorDesign || 'Loading...'}</span>
          </div> */}

          {
            doorDesigns.map((item, index) => (
              <div
                key={index}
                className={`image-option ${item.value === formData.doorDesign ? 'selected' : ''}`}
                onClick={() => {
                  onFormChange('doorDesign', item.value)
                  onFormChange('doorDesignImage', item.image)
                }}
              >
                <div className='image-wrapper'>
                  <img src={item.image} alt={item.value} />
                </div>
                <span className='image-label'>{item.value}</span>
              </div>
            ))
          }

        </div>

      </div>

      <div className="form-actions">
        <button onClick={onPrev} className="btn btn-secondary disabled">
          Prev
        </button>
        <button onClick={onNext} className="btn btn-primary">
          Next
        </button>
      </div>
    </div>
  )
}

export default DoorDesignForm
