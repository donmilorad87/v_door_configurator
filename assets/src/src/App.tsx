import { useEffect, useState } from 'react'
import { ToastContainer, toast } from 'react-toastify';
import './App.scss'
import Stepper from './components/shared/Stepper/Stepper'
import DoorDesignForm from './components/Step1-DoorDesign/DoorDesignForm' // 1
import DoorSystemForm from './components/Step2-DoorSystem/DoorSystemForm' // 2
import DimensionsForm from './components/Step3-Dimensions/DimensionsForm' // 3
import StylesForm from './components/Step4-Styles/StylesForm' // 4
import ColorForm from './components/Step5-Color/ColorForm' // 5
import HardwareForm from './components/Step6-Hardware/HardwareForm' // 6
import QuoteForm from './components/Step7-Quote/QuoteForm' // 7
import FinalPage from './components/Step8-Final/FinalPage' // 8
import { constants } from '../constants';

const steps = [
  { id: 1, label: 'Design' },
  { id: 2, label: 'Door System' },
  { id: 3, label: 'Dimensions' },
  { id: 4, label: 'Styles' },
  { id: 5, label: 'Color' },
  { id: 6, label: 'Hardware' },
  { id: 7, label: 'Get A Quote' },
  { id: 8, label: 'Complete' }
]

// Seed the *Image defaults alongside the default values so a customer who
// never clicks an option still has the matching image URL in their payload.
// Without this, the email body shows no thumbnail next to Door Design,
// Opening Direction, etc., because the *Image field stays empty.
const BASE = constants.base_url

const initialState = {
  // Step 1: Door Design
  doorDesign: 'Ace',
  doorDesignImage: `${BASE}/images/door-designs/ace.png`,

  // Step 2: Door System
  openningDirection: 'Left Swing',
  openningDirectionImage: `${BASE}/images/door-system/left-swing.png`,
  doorType: 'Single Door',
  doorTypeImage: `${BASE}/images/door-system/single-door.png`,
  transformType: 'None',
  transformTypeImage: `${BASE}/images/door-system/none.png`,
  sidelightType: 'None',
  sidelightTypeImage: `${BASE}/images/door-system/none.png`,

  // Step 3: Dimensions
  doorWidth: '28"',
  doorHeight: '79"',
  frameWidth: '29.500',
  frameHeight: '81.875',
  customFrameHeight: '',
  frameDepth: '4-9/16"',
  brickmould: 'No Brickmould',
  sidelightWidth: '12"',
  specialSidelightWidth: '',

  // Step 4: Styles
  doorStyle: 'Mahogany',
  doorStyleImage: `${BASE}/images/door-styles/mahogany.png`,
  frameStyle: 'Mahogany',
  frameStyleImage: `${BASE}/images/door-styles/mahogany.png`,

  // Step 5: Color
  doorColorOutsideType: "Unfinished",
  doorColorOutside: "",
  doorColorOutsideImage: "",

  doorColorInsideType: "Unfinished",
  doorColorSameColorToOutside: false,
  doorColorInside: "",
  doorColorInsideImage: "",

  doorColorFrameOutsideType: "Unfinished",
  doorColorFrameOutside: "",
  doorColorFrameOutsideImage: "",

  doorColorFrameInsideType: "Unfinished",
  doorColorFrameSameColorToOutside: false,
  doorColorFrameInside: "",
  doorColorFrameInsideImage: "",

  sillColor: 'Black',
  sillColorImage: `${BASE}/images/door-colors/sill/black.png`,
  hingeColor: 'Matte Black',
  hingeColorImage: `${BASE}/images/door-colors/hinge/matte-black.png`,

  // Step 6: Hardware — Tubular default has no image; only Multipoint carries one.
  lockingType: "",
  lockingSystem: 'Single Bore Passage Only',
  lockingSystemImage: '',

  // Step 7: Quote
  customerName: '',
  customerEmail: '',
  customerPhone: '',
  projectAddress: '',
  installationDate: '',
  specialRequirements: ''
}

function App() {
  const [currentStep, setCurrentStep] = useState(1)
  const [formData, setFormData] = useState(initialState)

  // Signal to the host page's toggle script that React has finished its
  // first commit — it listens for this to dismiss the loader and reveal the
  // configurator.
  useEffect(() => {
    window.dispatchEvent(new CustomEvent('visifib:ready'))
  }, [])

  const handleFormChange = (field: string, value: string | boolean) => {
    // console.log("form data changed:", field, value);
    setFormData(prev => ({
      ...prev,
      [field]: value
    }))
  }

  const handleRestart = () => {
    setFormData(initialState)
    setCurrentStep(1)
  }

  const getToastHTML = (step: string, errorFields: string[]) => {
    return (
      <div className="toast-html">
        <p>Please, fill out the following required fields!</p>
        <p>Step: <span className="red">{step}</span></p>
        <p>Fields:</p>
        <ul>
          {errorFields.map((field, index) => (
            <li key={index} className="red"><span>{field}</span></li>
          ))}
        </ul>
      </div>
    )
  }

  function isValidEmail(email: string) {
    if (!email || typeof email !== 'string') return false;
    const trimmedEmail = email.trim();
    if (trimmedEmail === '') return false;
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    return emailRegex.test(trimmedEmail);;
  }

  const handleFormSubmit = async () => {
    if (!constants.ajax_url) {
      toast('Configurator endpoint not configured.', { type: 'error' });
      return;
    }

    const lang = typeof document !== 'undefined' ? (document.documentElement.lang || 'en') : 'en';

    const loader = typeof document !== 'undefined'
      ? (document.getElementById('visifib-dc-loading') as HTMLDialogElement | null)
      : null;
    const showLoader = () => {
      if (!loader) return;
      if (typeof loader.showModal === 'function' && !loader.open) {
        try { loader.showModal(); } catch (_e) { loader.setAttribute('open', ''); }
      } else if (!loader.open) {
        loader.setAttribute('open', '');
      }
    };
    const hideLoader = () => {
      if (!loader) return;
      if (typeof loader.close === 'function' && loader.open) {
        try { loader.close(); } catch (_e) { loader.removeAttribute('open'); }
      } else {
        loader.removeAttribute('open');
      }
    };

    const body = new URLSearchParams();
    body.set('action', constants.action);
    body.set('nonce', constants.nonce);
    body.set('payload', JSON.stringify({
      ...formData,
      recipient_email: constants.recipient_email,
      lang,
    }));

    showLoader();
    try {
      const response = await fetch(constants.ajax_url, {
        method: 'POST',
        credentials: 'same-origin',
        body,
      });
      const data = await response.json();

      if (data && data.success) {
        setCurrentStep(steps.length);  // Go to the last page
      } else {
        const message = (data && data.data && data.data.message) ? data.data.message : 'Submission failed.';
        toast(message, { type: 'error' });
      }
    } catch (err) {
      toast('Submission failed. Please try again.', { type: 'error' });
    } finally {
      hideLoader();
    }
  }

  const validateStep = (step: number) => {
    const errorFields: string[] = []
    switch (step) {
      case 1:
        if (formData.doorDesign === '') errorFields.push('Door Design')
        break
      case 2:
        if (formData.openningDirection === '') errorFields.push('Openning Direction')
        if (formData.doorType === '') errorFields.push('Door Type')
        if (formData.transformType === '') errorFields.push('Transform Type')
        if (formData.sidelightType === '') errorFields.push('Sidelight Type')
        break
      case 3:
        if (formData.doorWidth === '') errorFields.push('Door Width')
        if (formData.doorHeight === '') errorFields.push('Door Height')
        if (formData.doorHeight === 'Custom') {
          if (formData.customFrameHeight === '') errorFields.push('Custom Frame Height')
        } else {
          if (formData.frameHeight === '') errorFields.push('Frame Height')
        }
        if (formData.frameWidth === '') errorFields.push('Frame Width')
        if (formData.frameDepth === '') errorFields.push('Frame Depth')
        if (formData.brickmould === '') errorFields.push('Brickmould')
        if (formData.sidelightType !== 'None') {
          if (formData.sidelightWidth === '') {
            errorFields.push('Sidelight Width')
          } else if (formData.sidelightWidth === 'Special Width') {
            const special = Number(formData.specialSidelightWidth)
            if (formData.specialSidelightWidth === '' || Number.isNaN(special)) {
              errorFields.push('Special Sidelight Width')
            } else if (special < 16 || special > 30) {
              errorFields.push('Special Sidelight Width (16 – 30)')
            }
          }
        }
        break
      case 4:
        if (formData.doorStyle === '') errorFields.push('Door Style')
        if (formData.frameStyle === '') errorFields.push('Frame Style')
        break
      case 5:
        if (formData.doorColorOutsideType !== "Unfinished") {
          if (formData.doorColorOutside === '') errorFields.push('Door Color Outside')
        }
        if (formData.doorColorInsideType !== "Unfinished") {
          if (formData.doorColorInside === '') errorFields.push('Door Color Inside')
        }
        if (formData.doorColorFrameOutsideType !== "Unfinished") {
          if (formData.doorColorFrameOutside === '') errorFields.push('Door Color Frame Outside')
        }
        if (formData.doorColorFrameInsideType !== "Unfinished") {
          if (formData.doorColorFrameInside === '') errorFields.push('Door Color Frame Inside')
        }
        if (formData.sillColor === '') errorFields.push('Sill Color')
        if (formData.hingeColor === '') errorFields.push('Hinge Color')
        break
      case 6:
        if (formData.lockingType === '') errorFields.push('Locking Type')
        if (formData.lockingSystem === '') errorFields.push('Locking System')
        break
      case 7:
        if (formData.customerName.length < 2) errorFields.push('Your Name')
        if (!isValidEmail(formData.customerEmail)) errorFields.push('Email Address')
        if (formData.customerPhone.length < 5) errorFields.push('Phone Number')
        if (formData.projectAddress === '') errorFields.push('Project Address')
        break
      default:
        break
    }

    if (errorFields.length > 0) {
      return {
        status: false,
        step: steps[step - 1].label,
        fields: errorFields
      }
    }

    return {
      status: true
    }
  }

  const handleNext = () => {
    if (currentStep < steps.length) {
      const validation = validateStep(currentStep)
      if (validation.status === true) {
        // If the current step is the last step, submit the form
        if (currentStep + 1 === steps.length) {
          handleFormSubmit()
        } else {
          // Otherwise, move to the next step
          setCurrentStep(currentStep + 1)
        }
      }
      else {
        const html = getToastHTML(validation.step!, validation.fields!);
        toast(html, { type: 'error', className: 'toast-error' });
      }
    }
  }

  const handlePrev = () => {
    if (currentStep > 1) {
      setCurrentStep(currentStep - 1)
    }
  }

  return (
    <div className="App">

      <Stepper
        steps={steps}
        currentStep={currentStep}
        setStep={setCurrentStep}
      />

      <div className="form-container">

        {currentStep === 1 && (
          <DoorDesignForm
            formData={formData}
            onFormChange={handleFormChange}
            onNext={handleNext}
            onPrev={handlePrev}
          />
        )}

        {currentStep === 2 && (
          <DoorSystemForm
            formData={formData}
            onFormChange={handleFormChange}
            onNext={handleNext}
            onPrev={handlePrev}
          />
        )}

        {currentStep === 3 && (
          <DimensionsForm
            formData={formData}
            onFormChange={handleFormChange}
            onNext={handleNext}
            onPrev={handlePrev}
          />
        )}

        {currentStep === 4 && (
          <StylesForm
            formData={formData}
            onFormChange={handleFormChange}
            onNext={handleNext}
            onPrev={handlePrev}
          />
        )}

        {currentStep === 5 && (
          <ColorForm
            formData={formData}
            onFormChange={handleFormChange}
            onNext={handleNext}
            onPrev={handlePrev}
          />
        )}

        {currentStep === 6 && (
          <HardwareForm
            formData={formData}
            onFormChange={handleFormChange}
            onNext={handleNext}
            onPrev={handlePrev}
          />
        )}

        {currentStep === 7 && (
          <QuoteForm
            formData={formData}
            onFormChange={handleFormChange}
            onNext={handleNext}
            onPrev={handlePrev}
          />
        )}

        {currentStep === 8 && (
          <FinalPage
            onPrev={handlePrev}
            onRestart={handleRestart}
          />
        )}

      </div>

      <ToastContainer
        position="top-center"
        autoClose={10000}
        hideProgressBar={false}
        newestOnTop={false}
        closeOnClick
        pauseOnFocusLoss
        pauseOnHover
      />
    </div>
  )
}

export default App
