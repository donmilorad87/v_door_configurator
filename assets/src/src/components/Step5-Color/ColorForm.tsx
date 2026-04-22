import React, { useEffect, useState } from 'react'
import './ColorForm.scss'
import { constants } from '../../../constants'
import { Tooltip } from 'react-tooltip'
import { translateValue } from '../../data/translateValue'

interface FormData {
  doorColorOutsideType: string, // Unfinished, Painted, Stained
  doorColorOutside: string,

  doorColorInsideType: string, // Unfinished, Painted, Stained
  doorColorSameColorToOutside: boolean,
  doorColorInside: string,

  doorColorFrameOutsideType: string, // Unfinished, Painted, Stained
  doorColorFrameOutside: string,

  doorColorFrameInsideType: string, // Unfinished, Painted, Stained
  doorColorFrameSameColorToOutside: boolean,
  doorColorFrameInside: string,

  sillColor: string, // Black, Mill Finish
  hingeColor: string  // Matte Black, Satin Nickel
}

interface DoorSystemFormProps {
  formData: FormData
  onFormChange: (field: string, value: string | boolean) => void
  onNext: () => void
  onPrev: () => void
}

const base_url = constants.base_url

const paintedColors = [
  { value: "Bright White", image: `${base_url}/images/door-colors/painted/bright-white.png` },
  { value: "Ice White", image: `${base_url}/images/door-colors/painted/ice-white.png` },
  { value: "Sandstone", image: `${base_url}/images/door-colors/painted/sandstone.png` },
  { value: "Maize", image: `${base_url}/images/door-colors/painted/maize.png` },
  { value: "Canyon Clay", image: `${base_url}/images/door-colors/painted/canyon-clay.png` },
  { value: "Pebble", image: `${base_url}/images/door-colors/painted/pebble.png` },
  { value: "Dover Grey", image: `${base_url}/images/door-colors/painted/dover-grey.png` },
  { value: "Sandalwood", image: `${base_url}/images/door-colors/painted/sandalwood.png` },
  { value: "Storm", image: `${base_url}/images/door-colors/painted/storm.png` },
  { value: "Windswept Smoke", image: `${base_url}/images/door-colors/painted/windswept-smoke.png` },
  { value: "Slate", image: `${base_url}/images/door-colors/painted/slate.png` },
  { value: "Midnight Surf", image: `${base_url}/images/door-colors/painted/midnight-surf.png` },
  { value: "Venetian Red", image: `${base_url}/images/door-colors/painted/venetian-red.png` },
  { value: "DB Red", image: `${base_url}/images/door-colors/painted/db-red.png` },
  { value: "Nutmeg", image: `${base_url}/images/door-colors/painted/nutmeg.png` },
  { value: "Commercial Brown", image: `${base_url}/images/door-colors/painted/commercial-brown.png` },
  { value: "Forest Green", image: `${base_url}/images/door-colors/painted/forest-green.png` },
  { value: "Dark Drift", image: `${base_url}/images/door-colors/painted/dark-drift.png` },
  { value: "Saddle Brown", image: `${base_url}/images/door-colors/painted/saddle-brown.png` },
  { value: "Black", image: `${base_url}/images/door-colors/painted/black.png` },
  { value: "Sable", image: `${base_url}/images/door-colors/painted/sable.png` },
  { value: "Wedgewood Blue", image: `${base_url}/images/door-colors/painted/wedgewood-blue.png` },
  { value: "Old World Blue", image: `${base_url}/images/door-colors/painted/old-world-blue.png` },
  { value: "Chestnut Brown", image: `${base_url}/images/door-colors/painted/chestnut-brown.png` },
  { value: "Espresso", image: `${base_url}/images/door-colors/painted/espresso.png` },
  { value: "Iron Ore", image: `${base_url}/images/door-colors/painted/iron-ore.png` }
]

const stainedColors = [
  { value: "Alpaca", image: `${base_url}/images/door-colors/stained/alpaca.png` },
  { value: "Sweet Honey", image: `${base_url}/images/door-colors/stained/sweet-honey.png` },
  { value: "Antique Barrel", image: `${base_url}/images/door-colors/stained/antique-barrel.png` },
  { value: "Tea With Milk", image: `${base_url}/images/door-colors/stained/tea-with-milk.png` },
  { value: "Cashew", image: `${base_url}/images/door-colors/stained/cashew.png` },
  { value: "Harvest", image: `${base_url}/images/door-colors/stained/harvest.png` },
  { value: "Auburn", image: `${base_url}/images/door-colors/stained/auburn.png` },
  { value: "Arabica", image: `${base_url}/images/door-colors/stained/arabica.png` },
  { value: "Acorn", image: `${base_url}/images/door-colors/stained/acorn.png` },
  { value: "Cigar", image: `${base_url}/images/door-colors/stained/cigar.png` },
  { value: "Charcoal", image: `${base_url}/images/door-colors/stained/charcoal.png` },
  { value: "Kenzie", image: `${base_url}/images/door-colors/stained/kenzie.png` },
  { value: "Rossi", image: `${base_url}/images/door-colors/stained/rossi.png` },
  { value: "Crimson", image: `${base_url}/images/door-colors/stained/crimson.png` },
  { value: "Denim", image: `${base_url}/images/door-colors/stained/denim.png` },
  { value: "Dusk", image: `${base_url}/images/door-colors/stained/dusk.png` },
  { value: "Brew", image: `${base_url}/images/door-colors/stained/brew.png` },
  { value: "Bridle", image: `${base_url}/images/door-colors/stained/bridle.png` },
  { value: "Midnight", image: `${base_url}/images/door-colors/stained/midnight.png` },
  { value: "Black Stain", image: `${base_url}/images/door-colors/stained/black-stain.png` }
];

const sillColors = [
  { value: "Black", image: `${base_url}/images/door-colors/sill/black.png` },
  { value: "Mill Finish", image: `${base_url}/images/door-colors/sill/mill-finish.png` }
]

const hingeColors = [
  { value: "Matte Black", image: `${base_url}/images/door-colors/hinge/matte-black.png` },
  { value: "Satin Nickel", image: `${base_url}/images/door-colors/hinge/satin-nickel.png` }
]

const ColorForm: React.FC<DoorSystemFormProps> = ({ formData, onFormChange, onNext, onPrev }) => {

  const [enlargeImages, setEnlargeImages] = useState({
    section1: false,
    section2: false,
    section3: false,
    section4: false
  })

  const enlargeHandler = (e: React.ChangeEvent<HTMLInputElement>) => {
    setEnlargeImages(prev => ({
      ...enlargeImages,
      [e.target.name]: e.target.checked
    }))
  }

  return (
    <div className="ColorForm">

      {/* ============================== DOOR OUTSIDE ======================================= */}
      <div className="form-section">

        <div className='section-header'>
          <label className="form-label">Door Outside</label> <div className='form-divider'></div>
        </div>

        <div className="form-tabs">

          <div
            className={`form-tab ${formData.doorColorOutsideType === 'Unfinished' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorOutsideType', "Unfinished")
              onFormChange('doorColorOutside', '')
              onFormChange('doorColorOutsideImage', '')
            }}>
            Unfinished
          </div>

          <div
            className={`form-tab ${formData.doorColorOutsideType === 'Painted' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorOutsideType', "Painted")
              onFormChange('doorColorOutside', '')
              onFormChange('doorColorOutsideImage', '')
            }}>
            Painted
          </div>

          <div
            className={`form-tab ${formData.doorColorOutsideType === 'Stained' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorOutsideType', "Stained")
              onFormChange('doorColorOutside', '')
              onFormChange('doorColorOutsideImage', '')
            }}>
            Stained
          </div>



        </div>

        {formData.doorColorOutsideType === 'Painted' &&
          <>
            {formData.doorColorOutside ?
              <div className='selected-color'>
                Selected: <span>{translateValue(formData.doorColorOutside)}</span>
              </div>
              : null
            }
            <div className='checkbox-field'>
              <input
                type='checkbox'
                name='section1'
                checked={enlargeImages.section1}
                onChange={enlargeHandler}
              />
              <label>Enlarge Colors</label>
            </div>
            <div className={`image-options ${enlargeImages.section1 ? 'wide-screen' : ''}`}>
              {paintedColors.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${enlargeImages.section1 ? 'larger-2' : 'default'} ${item.value === formData.doorColorOutside ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange('doorColorOutside', item.value)
                    onFormChange('doorColorOutsideImage', item.image)
                  }}
                >
                  <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-color-outside-${index}`} />
                  <Tooltip anchorSelect={`#tooltip-door-color-outside-${index}`}>
                    {translateValue(item.value)}
                  </Tooltip>
                </div>
              ))}
            </div>
          </>
        }

        {formData.doorColorOutsideType === 'Stained' &&
          <>
            {formData.doorColorOutside ?
              <div className='selected-color'>
                Selected: <span>{translateValue(formData.doorColorOutside)}</span>
              </div>
              : null
            }
            <div className='checkbox-field'>
              <input
                type='checkbox'
                name='section1'
                checked={enlargeImages.section1}
                onChange={enlargeHandler}
              />
              <label>Enlarge Colors</label>
            </div>
            <div className={`image-options ${enlargeImages.section1 ? 'wide-screen' : ''}`}>
              {stainedColors.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${enlargeImages.section1 ? 'larger-2' : 'default'} ${item.value === formData.doorColorOutside ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange('doorColorOutside', item.value)
                    onFormChange('doorColorOutsideImage', item.image)
                  }}
                >
                  <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-color-outside-${index}`} />
                  <Tooltip anchorSelect={`#tooltip-door-color-outside-${index}`}>
                    {translateValue(item.value)}
                  </Tooltip>
                </div>
              ))}
            </div>
          </>
        }

      </div>

      {/* ============================== DOOR INSIDE ======================================= */}

      <div className="form-section">

        <div className='section-header'>
          <label className="form-label">Door Inside</label> <div className='form-divider'></div>
        </div>

        <div className="form-tabs">

          <div
            className={`form-tab ${formData.doorColorInsideType === 'Unfinished' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorInsideType', "Unfinished")
              onFormChange('doorColorInside', '')
              onFormChange('doorColorInsideImage', '')
            }}>
            Unfinished
          </div>

          <div
            className={`form-tab ${formData.doorColorInsideType === 'Painted' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorInsideType', "Painted")
              onFormChange('doorColorInside', '')
              onFormChange('doorColorInsideImage', '')
            }}>
            Painted
          </div>

          <div
            className={`form-tab ${formData.doorColorInsideType === 'Stained' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorInsideType', "Stained")
              onFormChange('doorColorInside', '')
              onFormChange('doorColorInsideImage', '')
            }}>
            Stained
          </div>

        </div>

        {/* {
          formData.doorColorInsideType !== 'Unfinished' ?
            <div className="form-section">
              <div className="checkbox-field">
                <input type="checkbox" checked={formData.doorColorSameColorToOutside} onChange={doorInsideCheckboxHandler} />
                <label className="form-label">Apply same color to outside</label>
              </div>
            </div>
            : null
        } */}

        {formData.doorColorInsideType === 'Painted' &&
          <>
            {formData.doorColorInside ?
              <div className='selected-color'>
                Selected: <span>{translateValue(formData.doorColorInside)}</span>
              </div>
              : null
            }
            <div className='checkbox-field'>
              <input
                type='checkbox'
                name='section2'
                checked={enlargeImages.section2}
                onChange={enlargeHandler}
              />
              <label>Enlarge Colors</label>
            </div>
            <div className={`image-options ${enlargeImages.section1 ? 'wide-screen' : ''}`}>
              {paintedColors.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${enlargeImages.section2 ? 'larger-2' : 'default'} ${item.value === formData.doorColorInside ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange('doorColorInside', item.value)
                    onFormChange('doorColorInsideImage', item.image)
                  }}

                >
                  <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-color-inside-${index}`} />
                  <Tooltip anchorSelect={`#tooltip-door-color-inside-${index}`}>
                    {translateValue(item.value)}
                  </Tooltip>
                </div>
              ))}
            </div>
          </>
        }

        {formData.doorColorInsideType === 'Stained' &&
          <>
            {formData.doorColorInside ?
              <div className='selected-color'>
                Selected: <span>{translateValue(formData.doorColorInside)}</span>
              </div>
              : null
            }
            <div className='checkbox-field'>
              <input
                type='checkbox'
                name='section2'
                checked={enlargeImages.section2}
                onChange={enlargeHandler}
              />
              <label>Enlarge Colors</label>
            </div>
            <div className={`image-options ${enlargeImages.section1 ? 'wide-screen' : ''}`}>
              {stainedColors.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${enlargeImages.section2 ? 'larger-2' : 'default'} ${item.value === formData.doorColorInside ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange('doorColorInside', item.value)
                    onFormChange('doorColorInsideImage', item.image)
                  }}
                >
                  <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-color-inside-${index}`} />
                  <Tooltip anchorSelect={`#tooltip-door-color-inside-${index}`}>
                    {translateValue(item.value)}
                  </Tooltip>
                </div>
              ))}
            </div>
          </>
        }

      </div>

      {/* ============================== DOOR FRAME OUTSIDE ======================================= */}

      <div className="form-section">

        <div className='section-header'>
          <label className="form-label">Door Frame Outside</label> <div className='form-divider'></div>
        </div>

        <div className="form-tabs">

          <div
            className={`form-tab ${formData.doorColorFrameOutsideType === 'Unfinished' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorFrameOutsideType', "Unfinished")
              onFormChange('doorColorFrameOutside', '')
              onFormChange('doorColorFrameOutsideImage', '')
            }}>
            Unfinished
          </div>

          <div
            className={`form-tab ${formData.doorColorFrameOutsideType === 'Painted' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorFrameOutsideType', "Painted")
              onFormChange('doorColorFrameOutside', '')
              onFormChange('doorColorFrameOutsideImage', '')
            }}>
            Painted
          </div>

          <div
            className={`form-tab ${formData.doorColorFrameOutsideType === 'Stained' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorFrameOutsideType', "Stained")
              onFormChange('doorColorFrameOutside', '')
              onFormChange('doorColorFrameOutsideImage', '')
            }}>
            Stained
          </div>

        </div>

        {formData.doorColorFrameOutsideType === 'Painted' &&
          <>
            {formData.doorColorFrameOutside ?
              <div className='selected-color'>
                Selected: <span>{translateValue(formData.doorColorFrameOutside)}</span>
              </div>
              : null
            }
            <div className='checkbox-field'>
              <input
                type='checkbox'
                name='section3'
                checked={enlargeImages.section3}
                onChange={enlargeHandler}
              />
              <label>Enlarge Colors</label>
            </div>
            <div className={`image-options ${enlargeImages.section1 ? 'wide-screen' : ''}`}>
              {paintedColors.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${enlargeImages.section3 ? 'larger-2' : 'default'} ${item.value === formData.doorColorFrameOutside ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange('doorColorFrameOutside', item.value)
                    onFormChange('doorColorFrameOutsideImage', item.image)
                  }}

                >
                  <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-color-frame-outside-${index}`} />
                  <Tooltip anchorSelect={`#tooltip-door-color-frame-outside-${index}`}>
                    {translateValue(item.value)}
                  </Tooltip>
                </div>
              ))}
            </div>
          </>
        }

        {formData.doorColorFrameOutsideType === 'Stained' &&
          <>
            {formData.doorColorFrameOutside ?
              <div className='selected-color'>
                Selected: <span>{translateValue(formData.doorColorFrameOutside)}</span>
              </div>
              : null
            }
            <div className='checkbox-field'>
              <input
                type='checkbox'
                name='section3'
                checked={enlargeImages.section3}
                onChange={enlargeHandler}
              />
              <label>Enlarge Colors</label>
            </div>
            <div className={`image-options ${enlargeImages.section1 ? 'wide-screen' : ''}`}>
              {stainedColors.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${enlargeImages.section3 ? 'larger-2' : 'default'} ${item.value === formData.doorColorFrameOutside ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange('doorColorFrameOutside', item.value)
                    onFormChange('doorColorFrameOutsideImage', item.image)
                  }}
                >
                  <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-color-frame-outside-${index}`} />
                  <Tooltip anchorSelect={`#tooltip-door-color-frame-outside-${index}`}>
                    {translateValue(item.value)}
                  </Tooltip>
                </div>
              ))}
            </div>
          </>
        }

      </div>

      {/* ============================== DOOR FRAME INSIDE ======================================= */}

      <div className="form-section">

        <div className='section-header'>
          <label className="form-label">Door Frame Inside</label> <div className='form-divider'></div>
        </div>

        <div className="form-tabs">

          <div
            className={`form-tab ${formData.doorColorFrameInsideType === 'Unfinished' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorFrameInsideType', "Unfinished");
              onFormChange('doorColorFrameInside', '');
              onFormChange('doorColorFrameInsideImage', '');
            }}>
            Unfinished
          </div>

          <div
            className={`form-tab ${formData.doorColorFrameInsideType === 'Painted' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorFrameInsideType', "Painted");
              onFormChange('doorColorFrameInside', '');
              onFormChange('doorColorFrameInsideImage', '');
            }}>
            Painted
          </div>

          <div
            className={`form-tab ${formData.doorColorFrameInsideType === 'Stained' ? 'selected' : ''}`}
            onClick={() => {
              onFormChange('doorColorFrameInsideType', "Stained");
              onFormChange('doorColorFrameInside', '');
              onFormChange('doorColorFrameInsideImage', '');
            }}>
            Stained
          </div>

        </div>

        {/* {
          formData.doorColorFrameInsideType !== 'Unfinished' ?
            <div className="form-section">
              <div className="checkbox-field">
                <input type="checkbox" checked={formData.doorColorFrameSameColorToOutside} onChange={doorInsideFrameCheckboxHandler} />
                <label className="form-label">Apply same color to outside</label>
              </div>
            </div>
            : null
        } */}

        {formData.doorColorFrameInsideType === 'Painted' &&
          <>
            {formData.doorColorFrameInside ?
              <div className='selected-color'>
                Selected: <span>{translateValue(formData.doorColorFrameInside)}</span>
              </div>
              : null
            }
            <div className='checkbox-field'>
              <input
                type='checkbox'
                name='section4'
                checked={enlargeImages.section4}
                onChange={enlargeHandler}
              />
              <label>Enlarge Colors</label>
            </div>
            <div className={`image-options ${enlargeImages.section1 ? 'wide-screen' : ''}`}>
              {paintedColors.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${enlargeImages.section4 ? 'larger-2' : 'default'} ${item.value === formData.doorColorFrameInside ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange('doorColorFrameInside', item.value)
                    onFormChange('doorColorFrameInsideImage', item.image)
                  }}

                >
                  <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-color-frame-inside-${index}`} />
                  <Tooltip anchorSelect={`#tooltip-door-color-frame-inside-${index}`}>
                    {translateValue(item.value)}
                  </Tooltip>
                </div>
              ))}
            </div>
          </>
        }

        {formData.doorColorFrameInsideType === 'Stained' &&
          <>
            {formData.doorColorFrameInside ?
              <div className='selected-color'>
                Selected: <span>{translateValue(formData.doorColorFrameInside)}</span>
              </div>
              : null
            }
            <div className='checkbox-field'>
              <input
                type='checkbox'
                name='section4'
                checked={enlargeImages.section4}
                onChange={enlargeHandler}
              />
              <label>Enlarge Colors</label>
            </div>
            <div className={`image-options ${enlargeImages.section1 ? 'wide-screen' : ''}`}>
              {stainedColors.map((item, index) => (
                <div
                  key={index}
                  className={`image-option ${enlargeImages.section4 ? 'larger-2' : 'default'} ${item.value === formData.doorColorFrameInside ? 'selected' : ''}`}
                  onClick={() => {
                    onFormChange('doorColorFrameInside', item.value)
                    onFormChange('doorColorFrameInsideImage', item.image)
                  }}
                >
                  <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-color-frame-inside-${index}`} />
                  <Tooltip anchorSelect={`#tooltip-door-color-frame-inside-${index}`}>
                    {translateValue(item.value)}
                  </Tooltip>
                </div>
              ))}
            </div>
          </>
        }

      </div>

      <div className="form-section">

        <div className='section-header'>
          <label className="form-label">Sill</label><div className='form-divider'></div>
        </div>

        <div className="image-options">
          {sillColors.map((item, index) => (
            <div
              key={index}
              className={`image-option larger-1 ${item.value === formData.sillColor ? 'selected' : ''}`}
              onClick={() => {
                onFormChange('sillColor', item.value)
                onFormChange('sillColorImage', item.image)
              }}
            >
              <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-sill-color-${index}`} />
              <Tooltip anchorSelect={`#tooltip-door-sill-color-${index}`}>
                {translateValue(item.value)}
              </Tooltip>
            </div>
          ))}
        </div>

      </div>

      <div className="form-section">

        <div className='section-header'>
          <label className="form-label">Hinge</label><div className='form-divider'></div>
        </div>

        <div className="image-options">
          {hingeColors.map((item, index) => (
            <div
              key={index}
              className={`image-option larger-1 ${item.value === formData.hingeColor ? 'selected' : ''}`}
              onClick={() => {
                onFormChange('hingeColor', item.value)
                onFormChange('hingeColorImage', item.image)
              }}
            >
              <img src={item.image} alt={translateValue(item.value)} id={`tooltip-door-hinge-color-${index}`} />
              <Tooltip anchorSelect={`#tooltip-door-hinge-color-${index}`}>
                {translateValue(item.value)}
              </Tooltip>
            </div>
          ))}
        </div>

      </div>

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
