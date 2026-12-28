import { createTheme } from '@mui/material/styles';

// material ui custom theme
const theme = createTheme({
  palette: {
    primary: {
      50:  '#e3f2fd',   // lightest blue
      100: '#bbdefb',
      200: '#90caf9',
      300: '#64b5f6',
      400: '#42a5f5',
      500: '#2196f3',   // main blue
      600: '#1e88e5',
      700: '#1976d2',
      800: '#1565c0',
      900: '#0d47a1',
      950: '#082e6f',   // darkest blue
      main: '#2196f3',  // main color (same as 500)
      contrastText: '#ffffff',
    },
    secondary: {
      50: '#f7f8f8',
      100: '#edeef1',
      200: '#d8dbdf',
      300: '#b6bac3',
      400: '#8e95a2',
      500: '#6b7280',
      600: '#5b616e',
      700: '#4a4e5a',
      800: '#40444c',
      900: '#383a42',
      950: '#25272c',
      main: '#6b7280', // main color for secondary 500
      contrastText: '#ffffff', // text color(white) against secondary color
    },
    error: {
      main: '#f44336',
      contrastText: '#ffffff',
    },
    warning: {
      main: '#ffa726',
      contrastText: '#000000',
    },
    success: {
      main: '#4caf50',
      contrastText: '#ffffff',
    },
    danger: {
      main: '#e11d3f', // Similar to primary[600]
      contrastText: '#ffffff',
    },
    background: {
      default: '#f6f7f9',
      paper: '#ffffff',
    },
  },
  typography: {
    // You can customize typography here if needed
    fontFamily: "'Roboto', 'Helvetica', 'Arial', sans-serif",
  },
});

export default theme;
