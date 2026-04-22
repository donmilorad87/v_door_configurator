import React, { useEffect } from 'react'
import '@/components/shared/Form/Form.scss'

interface FormData {
  doorWidth: string
  doorHeight: string
  frameWidth: string
  frameHeight: string
  customFrameHeight: string
  frameDepth: string
  brickmould: string
  sidelightWidth: string
  specialSidelightWidth: string
  // Step 2: Door System
  doorType: string
  transformType: string
  sidelightType: string
}

interface DesignsFormProps {
  formData: FormData
  onFormChange: (field: string, value: string) => void
  onNext: () => void
  onPrev: () => void
}

const doorWidthOptions = ['28"', '30"', '32"', '34"', '36"', '42"']
const doorHeightOptions = ['79"', '84"', '95"', 'Custom']
const frameDepthOptions = ['4-9/16"', '6-9/16"', '7-1/4"', '7-9/16"', '9"']
const brickmouldOptions = [
  'Colonial Brickmould',
  'Contemporary Brickmould',
  'Brickmould Extension',
  'Loose Colonial Brickmould',
  'Loose Contemporary Brickmould',
  'No Brickmould'
]
const sidelightWidthOptions = ['12"', '14"', 'Special Width']

// Frame overhead added on top of door + sidelights. One sidelight uses the
// single-sidelight constant; two sidelights use the wider frame constant.
const FRAME_OVERHEAD_ONE_SIDELIGHT = 2.875
const FRAME_OVERHEAD_BOTH_SIDELIGHTS = 4.25

// Compute the "extended width" delta applied on top of the base door
// width — factoring doorType + sidelight configuration. Returned as a
// pure number so callers can both (a) compute the final frameWidth and
// (b) derive the min/max range helper text from it.
const computeExtendedWidth = (formData: FormData): number => {
  let extended = formData.doorType === 'Double Door' ? 1.0625 : 1.5

  const sidelightCount =
    formData.sidelightType === 'Both' ? 2
      : (formData.sidelightType === 'Left' || formData.sidelightType === 'Right') ? 1
        : 0

  if (sidelightCount > 0) {
    let sidelightWidthNum = 0
    if (formData.sidelightWidth === '12"') sidelightWidthNum = 12
    else if (formData.sidelightWidth === '14"') sidelightWidthNum = 14
    else if (formData.sidelightWidth === 'Special Width') {
      sidelightWidthNum = Number(formData.specialSidelightWidth) || 0
    }
    if (sidelightWidthNum > 0) {
      const overhead = sidelightCount === 2
        ? FRAME_OVERHEAD_BOTH_SIDELIGHTS
        : FRAME_OVERHEAD_ONE_SIDELIGHT
      extended = sidelightCount * sidelightWidthNum + overhead
    }
  }
  return extended
}

const computeExtendedHeight = (formData: FormData): number =>
  formData.transformType === 'Rectangle' ? 8.375 : 2.875

const DimensionsForm: React.FC<DesignsFormProps> = ({ formData, onFormChange, onNext, onPrev }) => {

  // Derived on every render — the min/max range helper text under Frame
  // Width / Frame Height is no longer shown, but we still need the door
  // base + extended overhead for the actual frameWidth/frameHeight writes.
  const parsedDoorWidth  = Number(formData.doorWidth.split('"')[0])
  const parsedDoorHeight = Number(formData.doorHeight.split('"')[0])
  const extendedWidth    = computeExtendedWidth(formData)
  const extendedHeight   = computeExtendedHeight(formData)

  useEffect(() => {

    // Persist the computed frameWidth / frameHeight into formData so the
    // rest of the app (step navigation, submission) sees a consistent
    // value. The range helpers themselves no longer need useState — they
    // derive directly above on every render.
    if (formData.doorType === 'Double Door') {
      onFormChange('frameWidth', ((parsedDoorWidth + extendedWidth) * 2).toFixed(3))
    } else {
      onFormChange('frameWidth', (parsedDoorWidth + extendedWidth).toFixed(3))
    }

    if (formData.doorHeight !== 'Custom') {
      onFormChange('frameHeight', (parsedDoorHeight + extendedHeight).toFixed(3))
      onFormChange('customFrameHeight', '')
    } else {
      onFormChange('frameHeight', '')
    }

  }, [
    formData.doorWidth,
    formData.doorHeight,
    formData.doorType,
    formData.transformType,
    formData.sidelightType,
    formData.sidelightWidth,
    formData.specialSidelightWidth,
  ])

  const showSidelightFields = formData.sidelightType !== 'None' && formData.sidelightType !== ''
  const showSpecialWidth    = showSidelightFields && formData.sidelightWidth === 'Special Width'
  const isCustomHeight      = formData.doorHeight === 'Custom'

  // Lightweight locale sniff so the Custom Frame Height placeholder shows
  // in French on /fr/... without routing through PHP or TP.
  const isFrench = typeof document !== 'undefined' && /^fr/i.test(document.documentElement.lang || '')
  const customHeightPlaceholder = isFrench
    ? 'Veuillez écrire la hauteur totale dont vous avez besoin.'
    : 'Please write total height you need.'

  return (
    <div className="main-form">

      <div className="form-grid">

        {/* ---------- Width group ---------- */}
        <div className="form-field">
          <label className="form-label">Door Width</label>
          <select
            value={formData.doorWidth}
            onChange={(e) => onFormChange('doorWidth', e.target.value)}
            className="form-select"
          >
            {doorWidthOptions.map(option => (
              <option key={option} value={option}>{option}</option>
            ))}
          </select>
        </div>

        {showSidelightFields && (
          <div className="form-field">
            <label className="form-label">Sidelight Width</label>
            <select
              value={formData.sidelightWidth}
              onChange={(e) => onFormChange('sidelightWidth', e.target.value)}
              className="form-select"
            >
              {sidelightWidthOptions.map(option => (
                <option key={option} value={option}>{option}</option>
              ))}
            </select>
          </div>
        )}

        {showSpecialWidth && (
          <div className="form-field">
            <label className="form-label">Special Width</label>
            <input
              type="number"
              min={16}
              max={30}
              step={1}
              value={formData.specialSidelightWidth}
              onChange={(e) => onFormChange('specialSidelightWidth', e.target.value)}
              className="form-input"
              placeholder="16 - 30"
            />
          </div>
        )}

        <div className="form-field">
          <label className="form-label">Frame Width</label>
          <input
            disabled
            type="text"
            value={formData.frameWidth + '"'}
            onChange={(e) => onFormChange('frameWidth', e.target.value)}
            className="form-input disabled notranslate"
            translate="no"
          />
        </div>

        {/* ---------- Height group ---------- */}
        <div className="form-field">
          <label className="form-label">Door Height</label>
          <select
            value={formData.doorHeight}
            onChange={(e) => onFormChange('doorHeight', e.target.value)}
            className="form-select"
          >
            {doorHeightOptions.map(option => (
              <option key={option} value={option}>{option}</option>
            ))}
          </select>
        </div>

        {isCustomHeight ? (
          <div className="form-field">
            <label className="form-label">Custom Frame Height</label>
            <input
              type="number"
              min={1}
              step={1}
              inputMode="numeric"
              value={formData.customFrameHeight}
              onChange={(e) => onFormChange('customFrameHeight', e.target.value)}
              className="form-input"
              placeholder={customHeightPlaceholder}
            />
            <div className="absolute-label">&quot;</div>
          </div>
        ) : (
          <div className="form-field">
            <label className="form-label">Frame Height</label>
            <input
              disabled
              type="text"
              value={formData.frameHeight + '"'}
              onChange={(e) => onFormChange('frameHeight', e.target.value)}
              className="form-input disabled notranslate"
              translate="no"
            />
          </div>
        )}

        {/* ---------- Remaining fields ---------- */}
        <div className="form-field">
          <label className="form-label">Frame Depth</label>
          <select
            value={formData.frameDepth}
            onChange={(e) => onFormChange('frameDepth', e.target.value)}
            className="form-select"
          >
            {frameDepthOptions.map(option => (
              <option key={option} value={option}>{option}</option>
            ))}
          </select>
        </div>

        <div className="form-field">
          <label className="form-label">Brickmould</label>
          <select
            value={formData.brickmould}
            onChange={(e) => onFormChange('brickmould', e.target.value)}
            className="form-select"
          >
            {brickmouldOptions.map(option => (
              <option key={option} value={option}>{option}</option>
            ))}
          </select>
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

export default DimensionsForm
