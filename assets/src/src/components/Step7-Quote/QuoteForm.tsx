import React from 'react'
import '@/components/shared/Form/Form.scss'

interface FormData {
  customerName: string
  customerEmail: string
  customerPhone: string
  projectAddress: string
  installationDate: string
  specialRequirements: string
}

interface QuoteFormProps {
  formData: FormData
  onFormChange: (field: string, value: string) => void
  onNext: () => void
  onPrev: () => void
}

const QuoteForm: React.FC<QuoteFormProps> = ({ formData, onFormChange, onNext, onPrev }) => {
  return (
    <div className="main-form">
      <div className="form-grid">
        <div className="form-field">
          <label className="form-label">
            Your Name <span className="required">*</span>
          </label>
          <input
            type="text"
            value={formData.customerName}
            onChange={(e) => onFormChange('customerName', e.target.value)}
            className="form-input"
            placeholder="Enter your full name"
          />
        </div>

        <div className="form-field">
          <label className="form-label">
            Email Address <span className="required">*</span>
          </label>
          <input
            type="email"
            value={formData.customerEmail}
            onChange={(e) => onFormChange('customerEmail', e.target.value)}
            className="form-input"
            placeholder="Enter your email address"
          />
        </div>

        <div className="form-field">
          <label className="form-label">
            Phone Number <span className="required">*</span>
          </label>
          <input
            type="tel"
            value={formData.customerPhone}
            onChange={(e) => onFormChange('customerPhone', e.target.value)}
            className="form-input"
            placeholder="Enter your phone number"
          />
        </div>

        <div className="form-field">
          <label className="form-label">
            Project Address <span className="required">*</span>
          </label>
          <textarea
            value={formData.projectAddress}
            onChange={(e) => onFormChange('projectAddress', e.target.value)}
            className="form-textarea"
            placeholder="Enter the installation address"
            rows={3}
          />
        </div>

        <div className="form-field">
          <label className="form-label">Preferred Installation Date</label>
          <input
            type="date"
            value={formData.installationDate}
            onChange={(e) => onFormChange('installationDate', e.target.value)}
            className="form-input"
            onClick={(e) => ((e.target) as HTMLInputElement).showPicker()}
          />
        </div>

        <div className="form-field">
          <label className="form-label">Special Requirements</label>
          <textarea
            value={formData.specialRequirements}
            onChange={(e) => onFormChange('specialRequirements', e.target.value)}
            className="form-textarea"
            placeholder="Any special requirements or notes"
            rows={3}
          />
        </div>
      </div>

      <div className="form-actions">
        <button onClick={onPrev} className="btn btn-secondary">
          Prev
        </button>
        <button onClick={onNext} className="btn btn-primary">
          Get Quote
        </button>
      </div>
    </div>
  )
}

export default QuoteForm
